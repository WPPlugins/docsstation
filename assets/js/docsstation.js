(function () {
	'use strict';

	var storagePrefix = 'docsstation:reading:';
	var storageKey = storagePrefix + window.location.pathname;
	var shell = document.querySelector('.docsstation-shell');
	var article = document.querySelector('.docsstation-entry-content');
	var progressBar = document.querySelector('.docsstation-reading-progress span');
	var learningConfig = window.DocsStationLearning;
	var recentStorageKey = 'docsstation:recent-documents';

	if (shell && article) {
		var savedFont = parseFloat(window.localStorage.getItem(storagePrefix + 'font') || window.localStorage.getItem(storageKey + ':font'));
		if (!isNaN(savedFont)) {
			article.style.setProperty('--docsstation-font-scale', savedFont);
		}
	}

	document.addEventListener('keydown', function (event) {
		if ((event.ctrlKey || event.metaKey) && 'k' === event.key.toLowerCase()) {
			var topSearch = document.getElementById('docsstation-topbar-search') || document.getElementById('docsstation-search');
			if (topSearch) {
				event.preventDefault();
				topSearch.focus();
				if (typeof topSearch.select === 'function') {
					topSearch.select();
				}
			}
		}
	});

	function updateReadingProgress() {
		if (!article || !progressBar) {
			return;
		}

		var articleTop = article.getBoundingClientRect().top + window.pageYOffset;
		var articleHeight = article.offsetHeight;
		var available = Math.max(1, articleHeight - window.innerHeight);
		var progress = Math.min(100, Math.max(0, ((window.pageYOffset - articleTop) / available) * 100));
		progressBar.style.width = progress + '%';
	}

	window.addEventListener('scroll', updateReadingProgress, { passive: true });
	window.addEventListener('resize', updateReadingProgress);
	updateReadingProgress();

	function searchHighlight(value, term) {
		var escapedValue = escapeCodeHtml(value);
		var escapedTerm = escapeCodeHtml(term).replace(/[.*+?^${}()|[\]\\]/g, '\\$&');
		return escapedValue.replace(new RegExp('(' + escapedTerm + ')', 'ig'), '<mark>$1</mark>');
	}

	Array.prototype.forEach.call(document.querySelectorAll('.docsstation-topbar-search, .docsstation-search'), function (form) {
		var input = form.querySelector('input[type="search"]');
		if (!input || !learningConfig) {
			return;
		}
		var suggestions = document.createElement('ul');
		var requestId = 0;
		suggestions.className = 'docsstation-search-suggestions';
		suggestions.hidden = true;
		form.appendChild(suggestions);

		function renderSuggestions(items, term) {
			suggestions.innerHTML = '';
			items.forEach(function (item) {
				var link = document.createElement('a');
				link.href = item.url;
				link.innerHTML = '<strong>' + searchHighlight(item.title, term) + '</strong>' +
					(item.category ? '<span>' + escapeCodeHtml(item.category) + '</span>' : '') +
					(item.excerpt ? '<small>' + searchHighlight(item.excerpt, term) + '</small>' : '');
				var listItem = document.createElement('li');
				listItem.appendChild(link);
				suggestions.appendChild(listItem);
			});
			suggestions.hidden = !items.length;
		}

		input.addEventListener('input', function () {
			var term = input.value.trim();
			requestId++;
			var currentRequest = requestId;
			if (term.length < 2) {
				suggestions.hidden = true;
				return;
			}
			window.fetch(learningConfig.restUrl + 'search?term=' + encodeURIComponent(term))
				.then(function (response) { return response.ok ? response.json() : []; })
				.then(function (items) {
					if (currentRequest === requestId) {
						renderSuggestions(items, term);
					}
				})
				.catch(function () {
					if (currentRequest === requestId) {
						suggestions.hidden = true;
					}
				});
		});
		input.addEventListener('keydown', function (event) {
			if ('Escape' === event.key) {
				suggestions.hidden = true;
			}
		});
		document.addEventListener('click', function (event) {
			if (!form.contains(event.target)) {
				suggestions.hidden = true;
			}
		});
	});

	function updateRecentlyViewed() {
		var recent = [];
		try {
			recent = JSON.parse(window.localStorage.getItem(recentStorageKey) || '[]');
		} catch (error) {
			recent = [];
		}
		if (shell && shell.getAttribute('data-document-id')) {
			var current = {
				id: shell.getAttribute('data-document-id'),
				title: shell.getAttribute('data-document-title'),
				url: shell.getAttribute('data-document-url')
			};
			recent = [current].concat(recent.filter(function (item) { return item.id !== current.id; })).slice(0, 5);
			window.localStorage.setItem(recentStorageKey, JSON.stringify(recent));
		}
		var recentPanel = document.querySelector('[data-recently-viewed]');
		if (recentPanel && recent.length) {
			var list = recentPanel.querySelector('.docsstation-recently-viewed__list');
			if (list) {
				recent.forEach(function (item) {
					var link = document.createElement('a');
					link.href = item.url;
					link.textContent = item.title;
					list.appendChild(link);
				});
				recentPanel.hidden = false;
			}
		}
	}

	updateRecentlyViewed();

	Array.prototype.forEach.call(document.querySelectorAll('[data-remove-bookmark]'), function (button) {
		button.addEventListener('click', function () {
			var documentId = button.getAttribute('data-remove-bookmark');
			if (!learningConfig || !documentId) {
				return;
			}
			button.disabled = true;
			fetch(learningConfig.restUrl + 'documents/' + encodeURIComponent(documentId) + '/learning', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': learningConfig.nonce },
				body: JSON.stringify({ bookmark: false })
			}).then(function (response) {
				if (!response.ok) {
					throw new Error('Unable to remove bookmark.');
				}
				var item = button.closest('.docsstation-item-card') || button.closest('.docsstation-dashboard-item');
				if (item) {
					item.remove();
				}
			}).catch(function () {
				button.disabled = false;
				button.textContent = 'Could not remove';
			});
		});
	});

	Array.prototype.forEach.call(document.querySelectorAll('[data-remove-note]'), function (button) {
		button.addEventListener('click', function () {
			var documentId = button.getAttribute('data-remove-note');
			if (!learningConfig || !documentId) {
				return;
			}
			button.disabled = true;
			fetch(learningConfig.restUrl + 'documents/' + encodeURIComponent(documentId) + '/personal', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': learningConfig.nonce },
				body: JSON.stringify({ note: '' })
			}).then(function (response) {
				if (!response.ok) {
					throw new Error('Unable to remove note.');
				}
				var item = button.closest('.docsstation-item-card') || button.closest('.docsstation-dashboard-item');
				if (item) {
					item.remove();
				}
			}).catch(function () {
				button.disabled = false;
				button.textContent = 'Could not delete';
			});
		});
	});

	Array.prototype.forEach.call(document.querySelectorAll('[data-remove-completed]'), function (button) {
		button.addEventListener('click', function () {
			var documentId = button.getAttribute('data-remove-completed');
			if (!learningConfig || !documentId) {
				return;
			}
			button.disabled = true;
			fetch(learningConfig.restUrl + 'documents/' + encodeURIComponent(documentId) + '/learning', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': learningConfig.nonce },
				body: JSON.stringify({ status: 'not_started' })
			}).then(function (response) {
				if (!response.ok) {
					throw new Error('Unable to remove completion.');
				}
				var item = button.closest('.docsstation-item-card') || button.closest('.docsstation-dashboard-item');
				if (item) {
					item.remove();
				}
			}).catch(function () {
				button.disabled = false;
				button.textContent = 'Could not update';
			});
		});
	});

	Array.prototype.forEach.call(document.querySelectorAll('[data-remove-important]'), function (button) {
		button.addEventListener('click', function () {
			var documentId = button.getAttribute('data-remove-important');
			if (!learningConfig || !documentId) {
				return;
			}
			button.disabled = true;
			fetch(learningConfig.restUrl + 'documents/' + encodeURIComponent(documentId) + '/personal', {
				method: 'POST',
				headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': learningConfig.nonce },
				body: JSON.stringify({ important: false })
			}).then(function (response) {
				if (!response.ok) {
					throw new Error('Unable to remove important.');
				}
				var item = button.closest('.docsstation-item-card') || button.closest('.docsstation-dashboard-item');
				if (item) {
					item.remove();
				}
			}).catch(function () {
				button.disabled = false;
				button.textContent = 'Could not update';
			});
		});
	});

	Array.prototype.forEach.call(document.querySelectorAll('[data-category-toggle]'), function (link) {
		link.addEventListener('click', function (event) {
			var category = link.closest('.docsstation-category-item');
			var documents = category ? category.querySelector(':scope > .docsstation-document-tree') : null;
			if (!documents) {
				return;
			}

			event.preventDefault();
			var isExpanded = !documents.hidden;
			documents.hidden = isExpanded;
			link.setAttribute('aria-expanded', isExpanded ? 'false' : 'true');
			if (category) {
				category.classList.toggle('is-expanded', !isExpanded);
			}
		});
	});

	function escapeCodeHtml(value) {
		return value.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;').replace(/"/g, '&quot;').replace(/'/g, '&#039;');
	}

	function highlightPython(code) {
		var pattern = /("""[\s\S]*?"""|'''[\s\S]*?'''|"(?:\\.|[^"\\])*"|'(?:\\.|[^'\\])*'|#[^\n]*|\b\d+(?:\.\d+)?\b|\b(?:class|def|return|if|else|elif|for|while|in|is|not|and|or|import|from|as|try|except|finally|with|lambda|yield|True|False|None|self)\b)/g;
		var output = '';
		var lastIndex = 0;
		var match;

		while ((match = pattern.exec(code))) {
			output += escapeCodeHtml(code.slice(lastIndex, match.index));
			var token = escapeCodeHtml(match[0]);
			var tokenClass = match[0].charAt(0) === '#' ? 'comment' : 'string';
			if (/^\d/.test(match[0])) {
				tokenClass = 'number';
			} else if (/^(class|def|return|if|else|elif|for|while|in|is|not|and|or|import|from|as|try|except|finally|with|lambda|yield|True|False|None|self)$/.test(match[0])) {
				tokenClass = 'keyword';
			}
			output += '<span class="docsstation-code-token--' + tokenClass + '">' + token + '</span>';
			lastIndex = pattern.lastIndex;
		}

		return output + escapeCodeHtml(code.slice(lastIndex));
	}

	Array.prototype.forEach.call(document.querySelectorAll('.docsstation-code-snippet code.language-python'), function (codeElement) {
		var snippet = codeElement.closest('.docsstation-code-snippet');
		var code = snippet ? snippet.getAttribute('data-code') : '';
		if (code) {
			codeElement.innerHTML = highlightPython(code);
		}
	});

	Array.prototype.forEach.call(document.querySelectorAll('[data-copy-code]'), function (button) {
		button.addEventListener('click', function () {
			var snippet = button.closest('.docsstation-code-snippet');
			var code = snippet ? snippet.getAttribute('data-code') : '';
			if (!code) {
				return;
			}

			function copied() {
				button.textContent = 'Copied';
				window.setTimeout(function () { button.textContent = 'Copy'; }, 1600);
			}

			if (navigator.clipboard && window.isSecureContext) {
				navigator.clipboard.writeText(code).then(copied).catch(function () {
					button.textContent = 'Copy failed';
				});

				return;
			}

			var fallback = document.createElement('textarea');
			fallback.value = code;
			fallback.setAttribute('readonly', '');
			fallback.style.position = 'fixed';
			fallback.style.opacity = '0';
			document.body.appendChild(fallback);
			fallback.select();
			try {
				if (document.execCommand('copy')) {
					copied();
				} else {
					button.textContent = 'Copy failed';
				}
			} finally {
				fallback.remove();
			}
		});
	});

	var feedback = document.querySelector('[data-feedback-document]');
	if (feedback && learningConfig) {
		var feedbackMessage = feedback.querySelector('.docsstation-feedback__message');
		var feedbackComment = feedback.querySelector('[data-feedback-comment]');
		Array.prototype.forEach.call(feedback.querySelectorAll('[data-feedback-rating]'), function (feedbackButton) {
			feedbackButton.addEventListener('click', function () {
				Array.prototype.forEach.call(feedback.querySelectorAll('[data-feedback-rating]'), function (item) {
					item.disabled = true;
				});
				window.fetch(learningConfig.restUrl + 'documents/' + encodeURIComponent(feedback.getAttribute('data-feedback-document')) + '/feedback', {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': learningConfig.nonce },
					body: JSON.stringify({
						rating: feedbackButton.getAttribute('data-feedback-rating'),
						comment: feedbackComment ? feedbackComment.value : ''
					})
				}).then(function (response) {
					if (!response.ok) {
						throw new Error('Unable to save document feedback.');
					}
					return response.json();
				}).then(function () {
					feedbackMessage.textContent = 'Thanks for your feedback.';
					feedback.classList.add('is-submitted');
				}).catch(function () {
					feedbackMessage.textContent = 'Could not save your feedback. Please try again.';
					Array.prototype.forEach.call(feedback.querySelectorAll('[data-feedback-rating]'), function (item) {
						item.disabled = false;
					});
				});
			});
		});
	}

	Array.prototype.forEach.call(document.querySelectorAll('[data-reading-action]'), function (button) {
		button.addEventListener('click', function () {
			var action = button.getAttribute('data-reading-action');
			if (article && ('increase-font' === action || 'decrease-font' === action)) {
				var current = parseFloat(article.style.getPropertyValue('--docsstation-font-scale')) || 1;
				if ('increase-font' === action) {
					current = Math.min(1.2, Math.round((current + 0.05) * 100) / 100);
				} else {
					current = Math.max(0.9, Math.round((current - 0.05) * 100) / 100);
				}
				article.style.setProperty('--docsstation-font-scale', current);
				window.localStorage.setItem(storagePrefix + 'font', current);
			}
		});
	});

	var toc = document.querySelector('.docsstation-toc');
	if (article && toc) {
		var headings = article.querySelectorAll('h2, h3');
		if (!headings.length) {
			var emptyToc = document.createElement('p');
			emptyToc.className = 'docsstation-nav-empty';
			emptyToc.textContent = 'No section headings.';
			toc.appendChild(emptyToc);
		}
		Array.prototype.forEach.call(headings, function (heading, index) {
			var id = heading.id || 'docsstation-section-' + (index + 1);
			heading.id = id;
			var link = document.createElement('a');
			link.href = '#' + id;
			link.textContent = heading.textContent;
			link.className = heading.tagName.toLowerCase() === 'h3' ? 'docsstation-toc-subitem' : '';
			toc.appendChild(link);
			link.addEventListener('click', function (event) {
				var target = document.getElementById(id);
				if (target) {
					event.preventDefault();
					var headerOffset = 132;
					var targetTop = target.getBoundingClientRect().top + window.pageYOffset - headerOffset;
					window.scrollTo({ top: Math.max(0, targetTop), behavior: 'smooth' });
					window.history.replaceState(null, '', '#' + id);
					target.setAttribute('tabindex', '-1');
					target.focus({ preventScroll: true });
				}
			});
		});

		if (headings.length && 'IntersectionObserver' in window) {
			var tocLinks = toc.querySelectorAll('a');
			var observer = new IntersectionObserver(function (entries) {
				entries.forEach(function (entry) {
					if (entry.isIntersecting) {
						Array.prototype.forEach.call(tocLinks, function (link) {
							link.classList.toggle('is-active', link.getAttribute('href') === '#' + entry.target.id);
						});
					}
				});
			}, { rootMargin: '-120px 0px -68% 0px' });

			Array.prototype.forEach.call(headings, function (heading) {
				observer.observe(heading);
			});
		}
	}

	var layout = document.querySelector('.docsstation-layout');
	var sidebarButtons = document.querySelectorAll('.docsstation-sidebar-toggle');
	Array.prototype.forEach.call(sidebarButtons, function (button) {
		button.addEventListener('click', function () {
			if (!layout) {
				return;
			}
			var side = button.getAttribute('data-sidebar');
			var hiddenClass = 'docsstation-' + side + '-hidden';
			var hidden = layout.classList.toggle(hiddenClass);
			button.setAttribute('aria-pressed', hidden ? 'true' : 'false');
			button.setAttribute('aria-expanded', hidden ? 'false' : 'true');
			button.classList.toggle('is-active', hidden);
		});
	});

	var documentId = shell ? shell.getAttribute('data-document-id') : '';
	var bookmarkButton = document.querySelector('[data-learning-action="bookmark"]');
	var statusSelect = document.querySelector('[data-learning-action="status"]');
	var completedButtons = document.querySelectorAll('[data-learning-action="completed"]');
	if (learningConfig && documentId && (bookmarkButton || statusSelect || completedButtons.length > 0)) {
		function showLearningError() {
			var message = document.querySelector('.docsstation-learning-error');
			if (!message) {
				message = document.createElement('span');
				message.className = 'docsstation-learning-error';
				message.setAttribute('role', 'status');
				(document.querySelector('.docsstation-reading-tools') || document.body).appendChild(message);
			}
			message.textContent = 'Could not save your learning update. Please try again.';
		}

		function updateLearningView(data) {
			if (bookmarkButton) {
				bookmarkButton.setAttribute('aria-pressed', data.bookmarked ? 'true' : 'false');
				var bookmarkLabel = bookmarkButton.querySelector('.docsstation-bookmark-label');
				if (bookmarkLabel) {
					bookmarkLabel.textContent = data.bookmarked ? 'Bookmarked' : 'Bookmark';
				} else {
					bookmarkButton.textContent = data.bookmarked ? 'Bookmarked' : 'Bookmark';
				}
				bookmarkButton.classList.toggle('is-active', data.bookmarked);
			}
			if (statusSelect && data.status) {
				statusSelect.value = data.status;
			}
			var isCompleted = (data.status === 'completed');
			Array.prototype.forEach.call(completedButtons, function (btn) {
				btn.setAttribute('aria-pressed', isCompleted ? 'true' : 'false');
				btn.classList.toggle('is-active', isCompleted);
				btn.classList.toggle('is-completed', isCompleted);
				var textSpan = btn.querySelector('.docsstation-complete-text');
				if (textSpan) {
					if (!btn.dataset.defaultLabel) {
						btn.dataset.defaultLabel = textSpan.textContent;
					}
					textSpan.textContent = isCompleted ? 'Completed' : btn.dataset.defaultLabel;
				} else {
					btn.textContent = isCompleted ? '✓ Completed' : 'Mark completed';
				}
			});
		}

		var noteField = document.querySelector('[data-personal-action="note"]');
		var importantButton = document.querySelector('[data-personal-action="important"]');
		if (learningConfig && documentId && (noteField || importantButton)) {
			var personalUrl = learningConfig.restUrl + 'documents/' + encodeURIComponent(documentId) + '/personal';
			var revisionState = {};
			var noteTimer;

			function updatePersonalView(data) {
				revisionState = data.revision || {};
				if (noteField) {
					noteField.value = data.note || '';
				}

				var highlightConfig = window.DocsStationLearning;
				if (highlightConfig && documentId && article && document.body.classList.contains('logged-in')) {
					var highlightsUrl = highlightConfig.restUrl + 'documents/' + encodeURIComponent(documentId) + '/highlights';
					function textNodes(root) {
						var walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT);
						var nodes = [];
						var node;
						while ((node = walker.nextNode())) {
							if (node.parentElement && !node.parentElement.closest('script,style,pre,mark')) {
								nodes.push(node);
							}
						}
						return nodes;
					}
					function markText(highlight) {
						var nodes = textNodes(article);
						for (var i = 0; i < nodes.length; i++) {
							var index = nodes[i].nodeValue.indexOf(highlight.text);
							if (index !== -1) {
								var range = document.createRange();
								range.setStart(nodes[i], index);
								range.setEnd(nodes[i], index + highlight.text.length);
								var mark = document.createElement('mark');
								mark.className = 'docsstation-highlight';
								mark.dataset.highlightId = highlight.id;
								mark.title = 'Remove highlight';
								mark.appendChild(range.extractContents());
								range.insertNode(mark);
								return;
							}
						}
					}
					function renderHighlights(data) {
						Array.prototype.forEach.call(article.querySelectorAll('.docsstation-highlight'), function (mark) {
							mark.replaceWith(document.createTextNode(mark.textContent));
						});
						data.forEach(markText);
					}
					window.fetch(highlightsUrl, { headers: { 'X-WP-Nonce': highlightConfig.nonce } }).then(function (response) {
						return response.ok ? response.json() : [];
					}).then(renderHighlights);
					article.addEventListener('mouseup', function () {
						var selection = window.getSelection();
						var text = selection ? selection.toString().trim() : '';
						if (!text || text.length > 500) {
							return;
						}
						window.fetch(highlightsUrl, {
							method: 'POST',
							headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': highlightConfig.nonce },
							body: JSON.stringify({ text: text })
						}).then(function (response) {
							return response.ok ? response.json() : [];
						}).then(function (data) {
							renderHighlights(data);
							selection.removeAllRanges();
						});
					});
					article.addEventListener('click', function (event) {
						if (event.target.classList.contains('docsstation-highlight')) {
							window.fetch(highlightsUrl + '?highlight_id=' + encodeURIComponent(event.target.dataset.highlightId), {
								method: 'DELETE',
								headers: { 'X-WP-Nonce': highlightConfig.nonce }
							}).then(function (response) {
								return response.ok ? response.json() : [];
							}).then(renderHighlights);
						}
					});
				}
				if (importantButton) {
					var important = !!revisionState.important;
					importantButton.setAttribute('aria-pressed', important ? 'true' : 'false');
					importantButton.classList.toggle('is-active', important);
					var importantLabel = importantButton.querySelector('.docsstation-important-label');
					if (importantLabel) {
						importantLabel.textContent = important ? 'Important saved' : 'Mark important';
					} else {
						importantButton.textContent = important ? 'Important saved' : 'Mark important';
					}
				}
			}

			function updatePersonal(payload) {
				return window.fetch(personalUrl, {
					method: 'POST',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': learningConfig.nonce },
					body: JSON.stringify(payload)
				}).then(function (response) {
					if (!response.ok) {
						throw new Error('Unable to save personal learning data.');
					}
					return response.json();
				}).then(updatePersonalView);
			}

			window.fetch(personalUrl, { headers: { 'X-WP-Nonce': learningConfig.nonce } }).then(function (response) {
				if (!response.ok) {
					throw new Error('Unable to load personal learning data.');
				}
				return response.json();
			}).then(updatePersonalView).catch(function () { });

			if (noteField) {
				noteField.addEventListener('input', function () {
					window.clearTimeout(noteTimer);
					var status = document.querySelector('.docsstation-note-status');
					if (status) {
						status.textContent = 'Saving…';
					}
					noteTimer = window.setTimeout(function () {
						updatePersonal({ note: noteField.value }).then(function () {
							if (status) {
								status.textContent = 'Saved';
							}
						}).catch(function () {
							if (status) {
								status.textContent = 'Could not save note.';
							}
						});
					}, 600);
				});
			}

			if (importantButton) {
				importantButton.addEventListener('click', function () {
					var nextValue = !revisionState.important;
					importantButton.disabled = true;
					updatePersonal({ important: nextValue }).catch(function () {
						var importantLabel = importantButton.querySelector('.docsstation-important-label');
						if (importantLabel) {
							importantLabel.textContent = 'Could not save';
						} else {
							importantButton.textContent = 'Could not save';
						}
					}).then(function () {
						importantButton.disabled = false;
					});
				});
			}
		}

		function requestLearning(payload) {
			return window.fetch(learningConfig.restUrl + 'documents/' + encodeURIComponent(documentId) + '/learning', {
				method: payload ? 'POST' : 'GET',
				headers: payload ? { 'Content-Type': 'application/json', 'X-WP-Nonce': learningConfig.nonce } : { 'X-WP-Nonce': learningConfig.nonce },
				body: payload ? JSON.stringify(payload) : undefined
			}).then(function (response) {
				if (!response.ok) {
					throw new Error('Unable to update learning data.');
				}
				return response.json();
			});
		}

		requestLearning().then(updateLearningView).catch(showLearningError);
		if (bookmarkButton) {
			bookmarkButton.addEventListener('click', function () {
				requestLearning({ bookmark: bookmarkButton.getAttribute('aria-pressed') !== 'true' }).then(updateLearningView).catch(showLearningError);
			});
		}
		Array.prototype.forEach.call(completedButtons, function (btn) {
			btn.addEventListener('click', function () {
				var isCurrentlyCompleted = btn.getAttribute('aria-pressed') === 'true';
				var newStatus = isCurrentlyCompleted ? 'not_started' : 'completed';
				btn.disabled = true;
				requestLearning({ status: newStatus }).then(function (res) {
					btn.disabled = false;
					updateLearningView(res);
				}).catch(function () {
					btn.disabled = false;
					showLearningError();
				});
			});
		});
		if (statusSelect) {
			statusSelect.addEventListener('change', function () {
				requestLearning({ status: statusSelect.value }).then(updateLearningView).catch(showLearningError);
			});
		}
	}

	var mobileButton = document.querySelector('.docsstation-mobile-toggle');
	if (mobileButton) {
		mobileButton.addEventListener('click', function () {
			var nav = document.getElementById('docsstation-nav');
			var expanded = mobileButton.getAttribute('aria-expanded') === 'true';
			mobileButton.setAttribute('aria-expanded', expanded ? 'false' : 'true');
			if (nav) {
				nav.hidden = expanded;
			}
		});
	}

	/* DocsStation Audio Player (Browser-Native Web Speech API) */
	var audioBar = document.getElementById('docsstation-audio-bar');
	if (audioBar && 'speechSynthesis' in window && 'SpeechSynthesisUtterance' in window) {
		var playToggle = document.getElementById('docsstation-audio-toggle');
		var playLabel = playToggle ? playToggle.querySelector('.docsstation-audio-label') : null;
		var progressWrap = document.getElementById('docsstation-audio-progress-wrap');
		var progressBar = document.getElementById('docsstation-audio-progress-bar');
		var timeDisplay = document.getElementById('docsstation-audio-time');
		var speedBtn = document.getElementById('docsstation-audio-speed');

		var chunks = [];
		var currentChunkIndex = 0;
		var isPlaying = false;
		var isPaused = false;
		var speeds = [1, 1.25, 1.5, 2];
		var currentSpeedIndex = 0;
		var currentUtterance = null;
		var defaultTimeText = timeDisplay ? timeDisplay.textContent : '';

		function splitTextIntoSentences(text) {
			if (!text) return [];
			var sentences = text.match(/[^.!?]+[.!?]+(\s+|$)|[^.!?]+$/g);
			if (!sentences) return [text];
			var result = [];
			for (var i = 0; i < sentences.length; i++) {
				var segment = sentences[i].trim();
				if (!segment) continue;
				if (segment.length > 200) {
					var words = segment.split(' ');
					var temp = '';
					for (var w = 0; w < words.length; w++) {
						if ((temp + ' ' + words[w]).length > 180) {
							if (temp) result.push(temp.trim());
							temp = words[w];
						} else {
							temp = temp ? temp + ' ' + words[w] : words[w];
						}
					}
					if (temp.trim()) result.push(temp.trim());
				} else {
					result.push(segment);
				}
			}
			return result;
		}

		function prepareChunks() {
			var textPieces = [];
			var header = document.querySelector('.docsstation-article-header h1');
			if (header && header.textContent.trim()) {
				textPieces.push(header.textContent.trim());
			}

			var content = document.querySelector('.docsstation-entry-content');
			if (content) {
				var clone = content.cloneNode(true);
				var excluded = clone.querySelectorAll('pre, code, script, style, noscript, svg, .docsstation-feedback, .docsstation-personal-tools, .wp-block-code, button');
				Array.prototype.forEach.call(excluded, function (el) {
					el.remove();
				});

				var blockElements = clone.querySelectorAll('p, h2, h3, h4, h5, h6, li, blockquote');
				if (blockElements.length > 0) {
					Array.prototype.forEach.call(blockElements, function (el) {
						var t = el.textContent.trim();
						if (t) {
							var sentences = splitTextIntoSentences(t);
							textPieces = textPieces.concat(sentences);
						}
					});
				} else {
					var rawText = clone.textContent.trim();
					if (rawText) {
						textPieces = textPieces.concat(splitTextIntoSentences(rawText));
					}
				}
			}

			return textPieces;
		}

		function updateProgress() {
			if (!chunks.length || !progressBar) return;
			var pct = Math.min(100, Math.round(((currentChunkIndex + 1) / chunks.length) * 100));
			progressBar.style.width = pct + '%';
			if (timeDisplay && isPlaying) {
				timeDisplay.textContent = pct + '%';
			}
		}

		function resetPlayer() {
			window.speechSynthesis.cancel();
			isPlaying = false;
			isPaused = false;
			currentChunkIndex = 0;
			chunks = [];
			currentUtterance = null;
			if (playLabel) playLabel.textContent = 'Listen to document';
			if (progressBar) progressBar.style.width = '0%';
			if (timeDisplay) timeDisplay.textContent = defaultTimeText;
			audioBar.classList.remove('is-playing', 'is-paused');
		}

		function speakNextChunk() {
			if (!isPlaying || isPaused) return;

			if (currentChunkIndex >= chunks.length) {
				resetPlayer();
				return;
			}

			updateProgress();

			var text = chunks[currentChunkIndex];
			currentUtterance = new SpeechSynthesisUtterance(text);
			currentUtterance.rate = speeds[currentSpeedIndex];

			var voices = window.speechSynthesis.getVoices();
			if (voices && voices.length > 0) {
				var lang = document.documentElement.lang || 'en';
				for (var v = 0; v < voices.length; v++) {
					if (voices[v].lang && voices[v].lang.toLowerCase().indexOf(lang.toLowerCase().substring(0, 2)) === 0) {
						currentUtterance.voice = voices[v];
						break;
					}
				}
			}

			currentUtterance.onend = function () {
				if (isPlaying && !isPaused) {
					currentChunkIndex++;
					speakNextChunk();
				}
			};

			currentUtterance.onerror = function (e) {
				if (e.error !== 'interrupted' && e.error !== 'canceled') {
					currentChunkIndex++;
					speakNextChunk();
				}
			};

			window.speechSynthesis.speak(currentUtterance);
		}

		if (playToggle) {
			playToggle.addEventListener('click', function () {
				if (!isPlaying) {
					chunks = prepareChunks();
					if (!chunks.length) return;

					window.speechSynthesis.cancel();
					isPlaying = true;
					isPaused = false;
					currentChunkIndex = 0;

					if (playLabel) playLabel.textContent = 'Pause';
					audioBar.classList.add('is-playing');
					audioBar.classList.remove('is-paused');

					speakNextChunk();
				} else if (isPaused) {
					isPaused = false;
					if (playLabel) playLabel.textContent = 'Pause';
					audioBar.classList.add('is-playing');
					audioBar.classList.remove('is-paused');

					window.speechSynthesis.cancel();
					speakNextChunk();
				} else {
					isPaused = true;
					window.speechSynthesis.cancel();
					if (playLabel) playLabel.textContent = 'Resume';
					if (timeDisplay) timeDisplay.textContent = 'Paused';
					audioBar.classList.remove('is-playing');
					audioBar.classList.add('is-paused');
				}
			});
		}

		if (progressWrap) {
			progressWrap.addEventListener('click', function (e) {
				if (!chunks.length) {
					chunks = prepareChunks();
				}
				if (!chunks.length) return;
				var rect = progressWrap.getBoundingClientRect();
				var clickX = e.clientX - rect.left;
				var pct = Math.max(0, Math.min(1, clickX / rect.width));
				currentChunkIndex = Math.floor(pct * chunks.length);
				if (currentChunkIndex >= chunks.length) currentChunkIndex = chunks.length - 1;

				window.speechSynthesis.cancel();
				if (!isPlaying || isPaused) {
					isPlaying = true;
					isPaused = false;
					if (playLabel) playLabel.textContent = 'Pause';
					audioBar.classList.add('is-playing');
					audioBar.classList.remove('is-paused');
				}
				speakNextChunk();
			});
		}

		if (speedBtn) {
			speedBtn.addEventListener('click', function () {
				currentSpeedIndex = (currentSpeedIndex + 1) % speeds.length;
				var spd = speeds[currentSpeedIndex];
				speedBtn.textContent = spd + 'x';
				if (isPlaying && !isPaused && currentUtterance) {
					window.speechSynthesis.cancel();
					speakNextChunk();
				}
			});
		}

		window.addEventListener('beforeunload', function () {
			if (window.speechSynthesis) {
				window.speechSynthesis.cancel();
			}
		});
	} else if (audioBar) {
		audioBar.hidden = true;
	}
}());
