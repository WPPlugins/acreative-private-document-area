/**
 * Area Riservata Pro - Caricamento di cartelle intere (admin).
 * Trascina file e cartelle nel riquadro, oppure usa il pulsante "Scegli una cartella".
 * Le sottocartelle vengono ricreate cosi' come sono sul tuo computer.
 */
(function () {
	'use strict';

	var cfg  = window.ARP_T;
	var zone = document.getElementById('arp-tree-zone');
	if (!cfg || !zone) {
		return;
	}

	var IGNORE   = ['.ds_store', 'thumbs.db', 'desktop.ini', '.localized'];
	var BATCH_N  = 10;
	var busy     = false;

	/* ---------- Interfaccia ---------- */

	zone.innerHTML =
		'<div class="arp-t-drop">' +
			'<strong>Trascina qui file o cartelle intere</strong>' +
			'<span>Le sottocartelle vengono create automaticamente.</span><br>' +
			'<button type="button" class="button arp-t-pick">Scegli una cartella</button>' +
			'<input type="file" class="arp-t-input" webkitdirectory multiple style="display:none">' +
			'<div class="arp-t-bar" style="display:none"><span></span></div>' +
			'<div class="arp-t-msg"></div>' +
		'</div>';

	var drop  = zone.querySelector('.arp-t-drop');
	var pick  = zone.querySelector('.arp-t-pick');
	var input = zone.querySelector('.arp-t-input');
	var bar   = zone.querySelector('.arp-t-bar');
	var fill  = bar.querySelector('span');
	var msg   = zone.querySelector('.arp-t-msg');

	function say(text, isErr) {
		msg.textContent = text;
		msg.className = 'arp-t-msg' + (isErr ? ' arp-t-err' : '');
	}

	function progress(done, total) {
		bar.style.display = 'block';
		fill.style.width = (total ? Math.round((done / total) * 100) : 0) + '%';
	}

	/* ---------- Raccolta di file e cartelle ---------- */

	function ignored(name) {
		return IGNORE.indexOf(String(name).toLowerCase()) !== -1;
	}

	function readAll(reader) {
		return new Promise(function (resolve, reject) {
			var all = [];
			(function next() {
				reader.readEntries(function (batch) {
					if (!batch.length) {
						resolve(all);
						return;
					}
					all = all.concat(Array.prototype.slice.call(batch));
					next();
				}, reject);
			})();
		});
	}

	function walk(entry, prefix, out) {
		if (entry.isFile) {
			if (ignored(entry.name)) {
				return Promise.resolve();
			}
			return new Promise(function (resolve) {
				entry.file(function (f) {
					out.files.push({ file: f, path: prefix + entry.name });
					resolve();
				}, function () {
					out.errors++;
					resolve();
				});
			});
		}

		if (entry.isDirectory) {
			var here = prefix + entry.name;
			out.dirs.push(here);
			return readAll(entry.createReader()).then(function (list) {
				return list.reduce(function (chain, e) {
					return chain.then(function () {
						return walk(e, here + '/', out);
					});
				}, Promise.resolve());
			}).catch(function () {
				out.errors++;
			});
		}

		return Promise.resolve();
	}

	function fromDrop(dt) {
		var out     = { files: [], dirs: [], tops: [], errors: 0 };
		var entries = [];

		// Le voci vanno lette subito, prima di qualsiasi operazione asincrona.
		if (dt.items && dt.items.length && dt.items[0].webkitGetAsEntry) {
			for (var i = 0; i < dt.items.length; i++) {
				if (dt.items[i].kind !== 'file') {
					continue;
				}
				var en = dt.items[i].webkitGetAsEntry();
				if (en) {
					entries.push(en);
				}
			}
		}

		if (!entries.length) {
			// Ripiego: solo file singoli.
			for (var k = 0; k < dt.files.length; k++) {
				if (!ignored(dt.files[k].name)) {
					out.files.push({ file: dt.files[k], path: dt.files[k].name });
					out.tops.push(dt.files[k].name);
				}
			}
			return Promise.resolve(out);
		}

		entries.forEach(function (e) {
			out.tops.push(e.name);
		});

		return entries.reduce(function (chain, e) {
			return chain.then(function () {
				return walk(e, '', out);
			});
		}, Promise.resolve()).then(function () {
			return out;
		});
	}

	function fromInput(fileList) {
		var out  = { files: [], dirs: [], tops: [], errors: 0 };
		var seen = {};
		var tops = {};

		for (var i = 0; i < fileList.length; i++) {
			var f   = fileList[i];
			var rel = f.webkitRelativePath || f.name;
			if (ignored(f.name)) {
				continue;
			}
			out.files.push({ file: f, path: rel });

			var parts = rel.split('/');
			tops[parts[0]] = true;
			var acc = '';
			for (var j = 0; j < parts.length - 1; j++) {
				acc = acc ? acc + '/' + parts[j] : parts[j];
				if (!seen[acc]) {
					seen[acc] = true;
					out.dirs.push(acc);
				}
			}
		}

		out.tops = Object.keys(tops);
		return out;
	}

	/* ---------- Invio al server ---------- */

	function base() {
		var fd = new FormData();
		fd.append('action', 'arp_admin_upload_tree');
		fd.append('_wpnonce', cfg.nonce);
		fd.append('user_id', cfg.uid);
		fd.append('folder', cfg.folder);
		return fd;
	}

	function send(fd) {
		return fetch(cfg.url, { method: 'POST', body: fd, credentials: 'same-origin' })
			.then(function (r) {
				return r.json();
			})
			.then(function (j) {
				if (j && j.success) {
					return j.data || {};
				}
				return { fail: -1, err: (j && j.data && j.data.err) ? j.data.err : 'Errore del server.' };
			})
			.catch(function () {
				return { fail: -1, err: 'Connessione interrotta o file troppo grande per il server.' };
			});
	}

	function run(job) {
		if (busy) {
			return;
		}

		if (!job.files.length && !job.dirs.length) {
			say('Nessun file da caricare.', true);
			return;
		}

		busy = true;

		var tooBig  = 0;
		var batches = [];
		var cur     = [];
		var size    = 0;
		var limit   = Math.max(cfg.max * 0.8, 1024 * 1024);

		job.files.forEach(function (it) {
			if (cfg.max && it.file.size > cfg.max) {
				tooBig++;
				return;
			}
			if (cur.length && (cur.length >= BATCH_N || size + it.file.size > limit)) {
				batches.push(cur);
				cur  = [];
				size = 0;
			}
			cur.push(it);
			size += it.file.size;
		});
		if (cur.length) {
			batches.push(cur);
		}

		var total = job.files.length;
		var done  = 0;
		var ok    = 0;
		var fail  = tooBig + job.errors;
		var lastE = tooBig ? 'alcuni file superano la dimensione massima consentita' : '';

		done += tooBig;
		progress(done, total);
		say('Caricamento in corso...', false);

		// 1) Cartelle (anche quelle vuote), a gruppi.
		var chain = Promise.resolve();
		for (var d = 0; d < job.dirs.length; d += 100) {
			(function (slice) {
				chain = chain.then(function () {
					var fd = base();
					slice.forEach(function (p) {
						fd.append('arp_dirs[]', p);
					});
					return send(fd).then(function (r) {
						if (r.fail === -1) {
							fail++;
							lastE = r.err;
						}
					});
				});
			})(job.dirs.slice(d, d + 100));
		}

		// 2) File, a lotti.
		batches.forEach(function (batch) {
			chain = chain.then(function () {
				var fd = base();
				batch.forEach(function (it) {
					fd.append('arp_files[]', it.file, it.file.name);
					fd.append('arp_paths[]', it.path);
				});
				return send(fd).then(function (r) {
					if (r.fail === -1) {
						fail += batch.length;
						lastE = r.err;
					} else {
						ok   += r.ok || 0;
						fail += r.fail || 0;
						if (r.err) {
							lastE = r.err;
						}
					}
					done += batch.length;
					progress(done, total);
					say('Caricati ' + ok + ' file su ' + total + '...', false);
				});
			});
		});

		// 3) Email riepilogativa (una sola).
		chain = chain.then(function () {
			if (!ok && !job.dirs.length) {
				return;
			}
			var fd = base();
			fd.append('arp_final', '1');
			job.tops.forEach(function (t) {
				fd.append('arp_top[]', t);
			});
			return send(fd);
		});

		chain.then(function () {
			busy = false;
			progress(total, total);

			var text = ok + (ok === 1 ? ' file caricato' : ' file caricati') + '.';
			if (fail) {
				text += ' ' + fail + (fail === 1 ? ' non caricato' : ' non caricati') + (lastE ? ' (' + lastE + ')' : '') + '.';
				say(text, true);
				var b = document.createElement('button');
				b.type = 'button';
				b.className = 'button';
				b.textContent = 'Aggiorna elenco';
				b.onclick = function () {
					window.location.reload();
				};
				msg.appendChild(document.createElement('br'));
				msg.appendChild(b);
			} else {
				say(text + ' Aggiorno l\'elenco...', false);
				setTimeout(function () {
					window.location.reload();
				}, 1200);
			}
		});
	}

	/* ---------- Eventi ---------- */

	drop.addEventListener('dragover', function (e) {
		e.preventDefault();
		drop.classList.add('arp-t-over');
	});

	drop.addEventListener('dragleave', function () {
		drop.classList.remove('arp-t-over');
	});

	function handleDrop(dt) {
		if (busy) {
			return;
		}
		say('Lettura delle cartelle...', false);
		fromDrop(dt).then(run);
	}

	drop.addEventListener('drop', function (e) {
		e.preventDefault();
		e.stopPropagation();
		drop.classList.remove('arp-t-over');
		document.body.classList.remove('arp-dragging-files');
		handleDrop(e.dataTransfer);
	});

	// Usato anche da extras-admin.js quando si trascina una cartella in un punto qualsiasi della pagina.
	window.ARP_TREE = { drop: handleDrop };

	pick.addEventListener('click', function () {
		if (!busy) {
			input.click();
		}
	});

	input.addEventListener('change', function () {
		if (input.files && input.files.length) {
			run(fromInput(input.files));
		}
		input.value = '';
	});
})();