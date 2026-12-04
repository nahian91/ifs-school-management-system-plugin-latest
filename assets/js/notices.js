/* ==========================================================================
   1. Notice & Event WP Media Uploader Controls (inc/notices/add-edit.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const editorRoot = document.querySelector('.ifs-educore-editor-root');
	if (!editorRoot || typeof jQuery === 'undefined' || typeof wp === 'undefined' || !wp.media) {
		return;
	}

	const $ = jQuery;

	function ifsSetupMediaUploader(buttonId, inputId, containerId, removeBtnId, isImage) {
		let mediaFrame;
		$('#' + buttonId).on('click', function (e) {
			e.preventDefault();
			if (mediaFrame) {
				mediaFrame.open();
				return;
			}
			mediaFrame = wp.media({
				title: 'Select or Upload Media File',
				button: { text: 'Use this file' },
				multiple: false
			});

			mediaFrame.on('select', function () {
				const attachment = mediaFrame.state().get('selection').first().toJSON();
				$('#' + inputId).val(attachment.url);

				if (isImage) {
					$('#' + containerId).html('<img src="' + attachment.url + '" alt="Preview">');
				} else {
					const fileName = attachment.filename || attachment.url.split('/').pop();
					$('#' + containerId).html('<div class="ifs-educore-attachment-preview-box">📄 ' + fileName + '</div>');
				}
				$('#' + removeBtnId).show();
			});

			mediaFrame.open();
		});

		$('#' + removeBtnId).on('click', function (e) {
			e.preventDefault();
			$('#' + inputId).val('');
			if (isImage) {
				$('#' + containerId).html('<span class="dashicons dashicons-format-image ifs-educore-media-placeholder"></span>');
			} else {
				$('#' + containerId).html('<span class="dashicons dashicons-media-document ifs-educore-media-placeholder"></span>');
			}
			$(this).hide();
		});
	}

	ifsSetupMediaUploader('upload_featured_image_btn', 'featured_image_input', 'featured_image_preview_container', 'remove_featured_image_btn', true);
	ifsSetupMediaUploader('upload_attachment_url_btn', 'attachment_url_input', 'attachment_url_preview_container', 'remove_attachment_url_btn', false);
});

/* ==========================================================================
   2. Notice & Event Directory DataTable Initialization (inc/notices/notice-list.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const listRoot = document.querySelector('.ifs-educore-list-root');
	if (!listRoot || typeof jQuery === 'undefined') {
		return;
	}

	const $ = jQuery;
	const tableEl = listRoot.querySelector('.ifs-educore-datatable');

	if (tableEl && $.fn.DataTable && !$.fn.DataTable.isDataTable(tableEl)) {
		$(tableEl).DataTable({
			pageLength: 15,
			ordering: true,
			responsive: true,
			language: {
				search: 'Filter Records:'
			}
		});
	}
});

/* ==========================================================================
   3. Photo Gallery Modal, Lightbox & Media Uploaders (inc/notices/gallery.php)
   ========================================================================== */
document.addEventListener('DOMContentLoaded', function () {
	const createModal = document.getElementById('ifsCreateAlbumModal');
	const openBtn     = document.getElementById('ifsOpenCreateAlbumModalBtn');
	const closeBtn    = document.getElementById('ifsCloseCreateModalBtn');
	const cancelBtn   = document.getElementById('ifsCancelCreateModalBtn');

	if (createModal && openBtn) {
		openBtn.addEventListener('click', function () {
			if (typeof createModal.showModal === 'function') {
				createModal.showModal();
			}
		});

		const closeModal = function () {
			if (typeof createModal.close === 'function') {
				createModal.close();
			}
		};
		if (closeBtn) closeBtn.addEventListener('click', closeModal);
		if (cancelBtn) cancelBtn.addEventListener('click', closeModal);

		createModal.addEventListener('click', function (e) {
			const rect = createModal.getBoundingClientRect();
			const isInDialog = (
				rect.top <= e.clientY &&
				e.clientY <= rect.top + rect.height &&
				rect.left <= e.clientX &&
				e.clientX <= rect.left + rect.width
			);
			if (!isInDialog) {
				closeModal();
			}
		});
	}

	const lightboxModal = document.getElementById('ifsLightboxModal');
	const lightboxImg   = document.getElementById('ifsLightboxImg');
	const closeLightBtn = document.getElementById('ifsCloseLightboxBtn');

	if (lightboxModal) {
		document.querySelectorAll('.ifs-trigger-lightbox').forEach(function (card) {
			card.addEventListener('click', function () {
				const fullUrl = this.getAttribute('data-img');
				if (fullUrl && lightboxImg && typeof lightboxModal.showModal === 'function') {
					lightboxImg.src = fullUrl;
					lightboxModal.showModal();
				}
			});
		});

		const closeLightbox = function () {
			if (typeof lightboxModal.close === 'function') {
				lightboxModal.close();
			}
			if (lightboxImg) lightboxImg.src = '';
		};

		if (closeLightBtn) closeLightBtn.addEventListener('click', closeLightbox);

		lightboxModal.addEventListener('click', function (e) {
			const rect = lightboxModal.getBoundingClientRect();
			const isInDialog = (
				rect.top <= e.clientY &&
				e.clientY <= rect.top + rect.height &&
				rect.left <= e.clientX &&
				e.clientX <= rect.left + rect.width
			);
			if (!isInDialog) {
				closeLightbox();
			}
		});
	}

	if (typeof jQuery !== 'undefined' && typeof wp !== 'undefined' && wp.media) {
		const $ = jQuery;

		let modalCoverFrame;
		$('#modal_upload_cover_btn').on('click', function (e) {
			e.preventDefault();
			if (modalCoverFrame) {
				modalCoverFrame.open();
				return;
			}
			modalCoverFrame = wp.media({
				title: 'Select Cover Image',
				button: { text: 'Use as Cover' },
				multiple: false
			});
			modalCoverFrame.on('select', function () {
				const attachment = modalCoverFrame.state().get('selection').first().toJSON();
				$('#modal_cover_image_input').val(attachment.url);
			});
			modalCoverFrame.open();
		});

		let coverFrame;
		$('#ifs_upload_cover_btn').on('click', function (e) {
			e.preventDefault();
			if (coverFrame) {
				coverFrame.open();
				return;
			}
			coverFrame = wp.media({
				title: 'Select Cover Image',
				button: { text: 'Use as Cover' },
				multiple: false
			});
			coverFrame.on('select', function () {
				const attachment = coverFrame.state().get('selection').first().toJSON();
				$('#ifs_cover_image_input').val(attachment.url);
			});
			coverFrame.open();
		});

		let multiFrame;
		const selectedUrls = [];
		$('#ifs_upload_multi_photos_btn').on('click', function (e) {
			e.preventDefault();
			if (multiFrame) {
				multiFrame.open();
				return;
			}
			multiFrame = wp.media({
				title: 'Select Gallery Photos',
				button: { text: 'Add Selected Photos' },
				multiple: true
			});

			multiFrame.on('select', function () {
				const selection = multiFrame.state().get('selection');
				selection.each(function (attachment) {
					const url = attachment.toJSON().url;
					if (selectedUrls.indexOf(url) === -1) {
						selectedUrls.push(url);
						$('#ifs_selected_previews_container').append(
							'<div class="ifs-educore-preview-chip">' +
							'<img src="' + url + '">' +
							'</div>'
						);
					}
				});
				$('#ifs_gallery_photo_urls_input').val(JSON.stringify(selectedUrls));
			});
			multiFrame.open();
		});
	}
});