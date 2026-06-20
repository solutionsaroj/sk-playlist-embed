(function () {
    'use strict';

    var SYEP = {
        init: function () {
            this.modal();
            this.lazyLoad();
            this.pagination();
        },

        modal: function () {
            document.addEventListener('click', function (e) {
                var card = e.target.closest('.syep-card');
                if (!card) return;

                var embedUrl = card.getAttribute('data-embed');
                if (!embedUrl) return;

                var modal = document.querySelector('.syep-modal');
                if (!modal) {
                    modal = document.createElement('div');
                    modal.className = 'syep-modal';
                    modal.setAttribute('aria-hidden', 'true');
                    modal.innerHTML =
                        '<div class="syep-modal__overlay"></div>' +
                        '<div class="syep-modal__content">' +
                        '<button class="syep-modal__close" aria-label="Close">&times;</button>' +
                        '<div class="syep-modal__video-wrapper">' +
                        '<iframe src="" frameborder="0" allow="autoplay; encrypted-media" allowfullscreen></iframe>' +
                        '</div></div>';
                    document.body.appendChild(modal);
                }

                var iframe = modal.querySelector('.syep-modal__video-wrapper iframe');
                var overlay = modal.querySelector('.syep-modal__overlay');
                var closeBtn = modal.querySelector('.syep-modal__close');

                iframe.src = embedUrl + '?autoplay=1&rel=0';
                overlay.onclick = function () { SYEP.closeModal(modal, iframe); };
                closeBtn.onclick = function () { SYEP.closeModal(modal, iframe); };
                modal.classList.add('active');
                modal.setAttribute('aria-hidden', 'false');
                document.body.style.overflow = 'hidden';
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') {
                    var modal = document.querySelector('.syep-modal.active');
                    if (modal) {
                        var iframe = modal.querySelector('.syep-modal__video-wrapper iframe');
                        SYEP.closeModal(modal, iframe);
                    }
                }
            });
        },

        closeModal: function (modal, iframe) {
            modal.classList.remove('active');
            modal.setAttribute('aria-hidden', 'true');
            if (iframe) iframe.src = '';
            document.body.style.overflow = '';
        },

        lazyLoad: function () {
            if ('IntersectionObserver' in window) {
                var images = document.querySelectorAll('.syep-card__thumbnail img[loading="lazy"]');
                if (images.length === 0) return;

                var observer = new IntersectionObserver(function (entries) {
                    entries.forEach(function (entry) {
                        if (entry.isIntersecting) {
                            var img = entry.target;
                            if (img.dataset.src) {
                                img.src = img.dataset.src;
                                img.removeAttribute('data-src');
                            }
                            observer.unobserve(img);
                        }
                    });
                }, {
                    rootMargin: '200px 0px'
                });

                images.forEach(function (img) {
                    if (img.dataset.src) {
                        observer.observe(img);
                    } else {
                        observer.observe(img);
                    }
                });
            }
        },

        pagination: function () {
            document.addEventListener('click', function (e) {
                var btn = e.target.closest('.syep-page-btn, .syep-page-num');
                if (!btn) return;

                var pagination = btn.closest('.syep-pagination');
                if (!pagination) return;

                var instanceId = pagination.getAttribute('data-instance');
                var wrapper = document.getElementById(instanceId);
                if (!wrapper) return;

                var page = parseInt(btn.getAttribute('data-page'), 10);
                var totalPages = parseInt(wrapper.getAttribute('data-total-pages'), 10);
                if (!page || !totalPages) return;

                wrapper.querySelectorAll('.syep-page').forEach(function (p) {
                    p.style.display = 'none';
                });

                var activePage = wrapper.querySelector('.syep-page[data-page="' + page + '"]');
                if (activePage) activePage.style.display = '';

                pagination.querySelectorAll('.syep-page-num').forEach(function (n) {
                    n.classList.remove('active');
                    n.removeAttribute('aria-current');
                });

                var activeNum = pagination.querySelector('.syep-page-num[data-page="' + page + '"]');
                if (activeNum) {
                    activeNum.classList.add('active');
                    activeNum.setAttribute('aria-current', 'page');
                }

                var prevBtn = pagination.querySelector('.syep-prev-page');
                var nextBtn = pagination.querySelector('.syep-next-page');
                if (prevBtn) {
                    prevBtn.disabled = page <= 1;
                    prevBtn.setAttribute('data-page', Math.max(1, page - 1));
                }
                if (nextBtn) {
                    nextBtn.disabled = page >= totalPages;
                    nextBtn.setAttribute('data-page', Math.min(totalPages, page + 1));
                }
            });
        }
    };

    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', function () {
            SYEP.init();
        });
    } else {
        SYEP.init();
    }
})();
