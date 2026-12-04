(function () {
					var panel = document.querySelector('.docsstation-xml-import-preview');
					var start = panel ? panel.querySelector('.docsstation-xml-import-start') : null;
					if (!panel || !start) {
						return;
					}
					var offset = 0;
					var total = parseInt(panel.getAttribute('data-total'), 10) || 0;
					var progress = panel.querySelector('.docsstation-xml-import-progress');
					var status = panel.querySelector('.docsstation-xml-import-status');
					var errors = panel.querySelector('.docsstation-xml-import-errors');
					function batch() {
						start.disabled = true;
						status.textContent = 'Importing…';
						var body = new URLSearchParams({
							action: 'docsstation_betterdocs_batch',
							nonce: panel.getAttribute('data-nonce'),
							token: panel.getAttribute('data-token'),
							offset: String(offset)
						});
						fetch(ajaxurl, { method: 'POST', headers: { 'Content-Type': 'application/x-www-form-urlencoded' }, body: body.toString() })
							.then(function (response) { return response.json(); })
							.then(function (result) {
								if (!result.success) {
									throw new Error(result.data && result.data.message ? result.data.message : 'Import failed.');
								}
								offset = result.data.next_offset;
								progress.value = offset;
								(result.data.errors || []).forEach(function (message) {
									var item = document.createElement('li');
									item.textContent = message;
									errors.appendChild(item);
								});
								if (result.data.done) {
									status.textContent = 'Import complete. Imported ' + result.data.imported + ', skipped ' + result.data.skipped + '.';
									return;
								}
								batch();
							})
							.catch(function (error) {
								status.textContent = error.message;
								start.disabled = false;
							});
					}
					start.addEventListener('click', batch);
				}());
