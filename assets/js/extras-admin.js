/* Area Riservata Pro - passo 2 (amministrazione):
   selezione multipla, spostamento con il trascinamento, caricamento con il trascinamento */
(function () {
	'use strict';

	var cfg = window.ARP_X || { max: 0 };

	function ready(fn) {
		if (document.readyState !== 'loading') {
			fn();
		} else {
			document.addEventListener('DOMContentLoaded', fn);
		}
	}

	function fmt(bytes) {
		if (bytes >= 1048576) {
			return (bytes / 1048576).toFixed(1).replace('.', ',') + ' MB';
		}
		if (bytes >= 1024) {
			return Math.round(bytes / 1024) + ' KB';
		}
		return bytes + ' B';
	}

	/* ---------- Selezione multipla ---------- */

	function initSelection(bulk) {
		if (!bulk) {
			return;
		}
		var all = document.getElementById('arp-a-selall');
		var count = bulk.querySelector('.arp-a-count');
		var buttons = bulk.querySelectorAll('button[name="bulk_action"]');

		function checks() {
			return document.querySelectorAll('.arp-a-check');
		}

		function sync() {
			var n = 0;
			var total = 0;
			checks().forEach(function (c) {
				var row = c.closest('.arp-a-item');
				total++;
				if (c.checked) {
					n++;
				}
				if (row) {
					row.classList.toggle('is-selected', c.checked);
				}
			});
			count.textContent = n + (n === 1 ? ' selezionato' : ' selezionati');
			buttons.forEach(function (b) {
				b.disabled = n === 0;
			});
			if (all) {
				all.checked = total > 0 && n === total;
				all.indeterminate = n > 0 && n < total;
			}
		}

		if (all) {
			all.addEventListener('change', function () {
				checks().forEach(function (c) {
					c.checked = all.checked;
				});
				sync();
			});
		}

		document.addEventListener('change', function (e) {
			if (e.target.classList && e.target.classList.contains('arp-a-check')) {
				sync();
			}
		});

		bulk.addEventListener('click', function (e) {
			var del = e.target.closest ? e.target.closest('button[value="delete"]') : null;
			if (del && !window.confirm('Eliminare definitivamente gli elementi selezionati?\nLe cartelle verranno eliminate con tutto il loro contenuto.')) {
				e.preventDefault();
			}
		});

		sync();
	}

	/* ---------- Spostamento con il trascinamento ---------- */

	function initDragMove(bulk) {
		if (!bulk) {
			return;
		}
		var dragIds = null;

		function selectedIds(row) {
			var chk = row.querySelector('.arp-a-check');
			if (chk && chk.checked) {
				return Array.prototype.map.call(document.querySelectorAll('.arp-a-check:checked'), function (c) {
					return c.value;
				});
			}
			return [row.getAttribute('data-id')];
		}

		function submitMove(ids, dest) {
			var f = document.createElement('form');
			f.setAttribute('method', 'post');
			f.setAttribute('action', bulk.getAttribute('action'));
			f.style.display = 'none';

			function add(name, value) {
				var i = document.createElement('input');
				i.type = 'hidden';
				i.name = name;
				i.value = value;
				f.appendChild(i);
			}

			Array.prototype.forEach.call(bulk.querySelectorAll('input[type="hidden"]'), function (h) {
				add(h.name, h.value);
			});
			add('bulk_action', 'move');
			add('dest', dest);
			ids.forEach(function (id) {
				add('ids[]', id);
			});

			document.body.appendChild(f);
			f.submit();
		}

		function target(e) {
			var t = e.target && e.target.closest ? e.target : e.target && e.target.parentNode;
			if (!t || !t.closest) {
				return null;
			}
			var row = t.closest('.arp-a-item[data-type="folder"]');
			if (row) {
				return { el: row, dest: row.getAttribute('data-id') };
			}
			var crumb = t.closest('.arp-a-crumbs a');
			if (crumb) {
				var m = /[?&]folder=(\d+)/.exec(crumb.getAttribute('href') || '');
				return { el: crumb, dest: m ? m[1] : '0' };
			}
			return null;
		}

		function clearDrop() {
			document.querySelectorAll('.is-drop').forEach(function (el) {
				el.classList.remove('is-drop');
			});
		}

		document.addEventListener('dragstart', function (e) {
			var row = e.target && e.target.closest ? e.target.closest('.arp-a-item[draggable="true"]') : null;
			if (!row) {
				return;
			}
			dragIds = selectedIds(row);
			e.dataTransfer.effectAllowed = 'move';
			try {
				e.dataTransfer.setData('text/plain', 'arp-move');
			} catch (x) {}
			dragIds.forEach(function (id) {
				var el = document.querySelector('.arp-a-item[data-id="' + id + '"]');
				if (el) {
					el.classList.add('is-dragging');
				}
			});
		});

		document.addEventListener('dragover', function (e) {
			if (!dragIds) {
				return;
			}
			clearDrop();
			var t = target(e);
			if (t && dragIds.indexOf(t.dest) === -1) {
				e.preventDefault();
				e.dataTransfer.dropEffect = 'move';
				t.el.classList.add('is-drop');
			}
		});

		document.addEventListener('drop', function (e) {
			if (!dragIds) {
				return;
			}
			var t = target(e);
			clearDrop();
			if (t && dragIds.indexOf(t.dest) === -1) {
				e.preventDefault();
				var ids = dragIds;
				dragIds = null;
				submitMove(ids, t.dest);
			}
		});

		document.addEventListener('dragend', function () {
			dragIds = null;
			clearDrop();
			document.querySelectorAll('.is-dragging').forEach(function (el) {
				el.classList.remove('is-dragging');
			});
		});
	}

	/* ---------- Caricamento con il trascinamento ---------- */

	function initUpload() {
		var form = document.querySelector('form[enctype="multipart/form-data"]');
		var crumbs = document.querySelector('.arp-a-crumbs');
		if (!form || !crumbs) {
			return;
		}

		var zone = document.createElement('div');
		zone.className = 'arp-a-drop';
		zone.innerHTML =
			'<div class="arp-a-drop-in"><strong>Trascina qui i file da caricare</strong>' +
			'<span>oppure <button type="button" class="button-link arp-a-pick">scegli dal computer</button></span></div>' +
			'<div class="arp-a-prog" hidden><div class="arp-a-prog-bar"><i></i></div></div>' +
			'<div class="arp-a-msg" aria-live="polite"></div>';
		crumbs.parentNode.insertBefore(zone, crumbs);

		var picker = document.createElement('input');
		picker.type = 'file';
		picker.multiple = true;
		picker.hidden = true;
		zone.appendChild(picker);

		var bar = zone.querySelector('.arp-a-prog-bar i');
		var prog = zone.querySelector('.arp-a-prog');
		var msg = zone.querySelector('.arp-a-msg');
		var busy = false;
		var depth = 0;

		function say(text, isError) {
			msg.textContent = text;
			msg.className = 'arp-a-msg' + (isError ? ' is-error' : '');
		}

		function hasFiles(e) {
			var t = e.dataTransfer && e.dataTransfer.types;
			return !!t && Array.prototype.indexOf.call(t, 'Files') !== -1;
		}

		function endDrag() {
			depth = 0;
			document.body.classList.remove('arp-dragging-files');
			zone.classList.remove('is-over');
		}

		function send(batch, onProgress, cb) {
			var fd = new FormData();
			Array.prototype.forEach.call(form.querySelectorAll('input[type="hidden"]'), function (h) {
				fd.append(h.name, h.value);
			});
			batch.forEach(function (f) {
				fd.append('arp_files[]', f, f.name);
			});

			var xhr = new XMLHttpRequest();
			xhr.open('POST', form.getAttribute('action'));
			xhr.upload.onprogress = function (e) {
				if (e.lengthComputable) {
					onProgress(e.loaded);
				}
			};
			xhr.onload = function () {
				if (xhr.status >= 200 && xhr.status < 400) {
					cb(null, xhr.responseURL);
				} else {
					cb('errore ' + xhr.status);
				}
			};
			xhr.onerror = function () {
				cb('connessione interrotta');
			};
			xhr.send(fd);
		}

		function start(files, dirs) {
			if (busy) {
				return;
			}
			var max = cfg.max || 0;
			var ok = [];
			var tooBig = [];

			files.forEach(function (f) {
				if (max && f.size > max) {
					tooBig.push(f.name);
				} else {
					ok.push(f);
				}
			});

			var notes = [];
			if (dirs) {
				notes.push('Le cartelle non si possono trascinare: crea prima la cartella e poi trascina i file al suo interno.');
			}
			if (tooBig.length) {
				notes.push('Troppo grandi per il server (limite ' + fmt(max) + '): ' + tooBig.join(', '));
			}

			if (!ok.length) {
				say(notes.join(' ') || 'Nessun file da caricare.', true);
				return;
			}
			if (notes.length && !window.confirm(notes.join('\n') + '\n\nCaricare gli altri file?')) {
				return;
			}

			var limit = max ? Math.floor(max * 0.9) : Infinity;
			var batches = [];
			var cur = [];
			var size = 0;
			ok.forEach(function (f) {
				if (cur.length && size + f.size > limit) {
					batches.push(cur);
					cur = [];
					size = 0;
				}
				cur.push(f);
				size += f.size;
			});
			if (cur.length) {
				batches.push(cur);
			}

			var total =
				ok.reduce(function (s, f) {
					return s + f.size;
				}, 0) || 1;
			var done = 0;
			var idx = 0;
			var lastUrl = '';

			busy = true;
			prog.hidden = false;
			zone.classList.add('is-busy');

			function setP(bytes) {
				var p = Math.min(100, Math.round((bytes / total) * 100));
				bar.style.width = p + '%';
				say('Caricamento in corso… ' + p + '% (' + ok.length + (ok.length === 1 ? ' file' : ' file') + ')');
			}

			function fail(err) {
				busy = false;
				zone.classList.remove('is-busy');
				prog.hidden = true;
				say('Caricamento non riuscito (' + err + '). Aggiorna la pagina per vedere cosa è stato caricato.', true);
			}

			function next() {
				if (idx >= batches.length) {
					setP(total);
					say('Caricamento completato, aggiorno la pagina…');
					window.location.href = lastUrl || window.location.href;
					return;
				}
				var batch = batches[idx++];
				var bsize = batch.reduce(function (s, f) {
					return s + f.size;
				}, 0);
				send(
					batch,
					function (loaded) {
						setP(done + Math.min(loaded, bsize));
					},
					function (err, url) {
						if (err) {
							fail(err);
							return;
						}
						done += bsize;
						lastUrl = url;
						setP(done);
						next();
					}
				);
			}

			setP(0);
			next();
		}

		function collect(dt) {
			var files = [];
			var dirs = 0;
			var i;
			if (window.ARP_TREE && dt.items && dt.items.length) {
				for (i = 0; i < dt.items.length; i++) {
					var e0 = dt.items[i].kind === 'file' && dt.items[i].webkitGetAsEntry ? dt.items[i].webkitGetAsEntry() : null;
					if (e0 && e0.isDirectory) {
						window.ARP_TREE.drop(dt);
						return;
					}
				}
			}
			if (dt.items && dt.items.length) {
				for (i = 0; i < dt.items.length; i++) {
					var it = dt.items[i];
					if (it.kind !== 'file') {
						continue;
					}
					var entry = it.webkitGetAsEntry ? it.webkitGetAsEntry() : null;
					if (entry && entry.isDirectory) {
						dirs++;
						continue;
					}
					var f = it.getAsFile();
					if (f) {
						files.push(f);
					}
				}
			} else {
				for (i = 0; i < dt.files.length; i++) {
					files.push(dt.files[i]);
				}
			}
			start(files, dirs);
		}

		document.addEventListener('dragenter', function (e) {
			if (hasFiles(e)) {
				depth++;
				document.body.classList.add('arp-dragging-files');
			}
		});
		document.addEventListener('dragleave', function (e) {
			if (hasFiles(e)) {
				depth = Math.max(0, depth - 1);
				if (!depth) {
					endDrag();
				}
			}
		});
		document.addEventListener('dragover', function (e) {
			if (hasFiles(e)) {
				e.preventDefault();
				zone.classList.add('is-over');
			}
		});
		document.addEventListener('drop', function (e) {
			if (hasFiles(e)) {
				e.preventDefault();
				endDrag();
				collect(e.dataTransfer);
			}
		});

		zone.querySelector('.arp-a-pick').addEventListener('click', function () {
			picker.click();
		});
		picker.addEventListener('change', function () {
			var files = Array.prototype.slice.call(picker.files);
			picker.value = '';
			start(files, 0);
		});
	}

	ready(function () {
		if (!document.querySelector('.arp-a-list')) {
			return;
		}
		var bulk = document.getElementById('arp-bulk-form');
		initSelection(bulk);
		initDragMove(bulk);
		initUpload();
	});
})();
