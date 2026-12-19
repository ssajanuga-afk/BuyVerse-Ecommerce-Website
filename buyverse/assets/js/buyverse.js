/**
 * BuyVerse.lk Frontend Validation & AJAX Interactions
 */

(function () {
    'use strict';

    const REGEX = {
        name: /^[A-Za-z]+(?:\s+[A-Za-z]+)*$/,
        email: /^[^\s@]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}$/,
        phone: /^07\d{8}$/,
        passwordUpper: /[A-Z]/,
        passwordLower: /[a-z]/,
        passwordDigit: /\d/,
        passwordSpecial: /[^A-Za-z\d]/
    };

    function setFieldError(input, message) {
        if (!input) return false;
        input.classList.add('is-invalid');
        input.classList.remove('is-valid');

        let feedback = input.parentElement.querySelector('.invalid-feedback');
        if (!feedback && input.closest('.input-group')) {
            feedback = input.closest('.input-group').parentElement.querySelector('.invalid-feedback');
        }
        if (!feedback) {
            feedback = document.createElement('div');
            feedback.className = 'invalid-feedback';
            const targetParent = input.closest('.input-group') ? input.closest('.input-group').parentElement : input.parentElement;
            targetParent.appendChild(feedback);
        }
        feedback.textContent = message;
        return false;
    }

    function clearFieldError(input) {
        if (!input) return true;
        input.classList.remove('is-invalid');
        input.classList.add('is-valid');
        const targetParent = input.closest('.input-group') ? input.closest('.input-group').parentElement : input.parentElement;
        const feedback = targetParent.querySelector('.invalid-feedback');
        if (feedback) {
            feedback.textContent = '';
        }
        return true;
    }

    function validateField(input) {
        const rule = input.dataset.validate;
        if (!rule) return true;

        const val = input.value;
        const trimmed = val.trim();

        if (rule === 'name') {
            if (trimmed === '') return setFieldError(input, 'Full name is required.');
            if (trimmed.length < 3 || trimmed.length > 50) return setFieldError(input, 'Name must be between 3 and 50 characters.');
            if (!REGEX.name.test(trimmed)) return setFieldError(input, 'Name may only contain letters and spaces.');
            return clearFieldError(input);
        }

        if (rule === 'email') {
            if (trimmed === '') return setFieldError(input, 'Email address is required.');
            if (!REGEX.email.test(trimmed) || trimmed.includes('..')) return setFieldError(input, 'Enter a valid email address (e.g., user@gmail.com).');
            return clearFieldError(input);
        }

        if (rule === 'phone') {
            if (trimmed === '') return setFieldError(input, 'Phone number is required.');
            if (!REGEX.phone.test(trimmed)) return setFieldError(input, 'Enter a valid 10-digit Sri Lankan mobile number starting with 07 (e.g., 0771234567).');
            return clearFieldError(input);
        }

        if (rule === 'password') {
            if (val === '') return setFieldError(input, 'Password is required.');
            if (val.length < 8) return setFieldError(input, 'Password must be at least 8 characters.');
            if (!REGEX.passwordUpper.test(val)) return setFieldError(input, 'Password needs at least one uppercase letter.');
            if (!REGEX.passwordLower.test(val)) return setFieldError(input, 'Password needs at least one lowercase letter.');
            if (!REGEX.passwordDigit.test(val)) return setFieldError(input, 'Password needs at least one number.');
            if (!REGEX.passwordSpecial.test(val)) return setFieldError(input, 'Password needs at least one special character.');
            return clearFieldError(input);
        }

        if (rule === 'password-required') {
            if (val === '') return setFieldError(input, 'Password is required.');
            return clearFieldError(input);
        }

        if (rule === 'confirm-password') {
            const targetSelector = input.dataset.match || '#password';
            const passwordInput = document.querySelector(targetSelector);
            if (val === '') return setFieldError(input, 'Please confirm your password.');
            if (passwordInput && val !== passwordInput.value) return setFieldError(input, 'Confirm password does not match.');
            return clearFieldError(input);
        }

        if (rule === 'address') {
            if (trimmed === '') return setFieldError(input, 'Delivery address is required.');
            if (trimmed.length < 5 || trimmed.length > 255) return setFieldError(input, 'Address must be between 5 and 255 characters.');
            return clearFieldError(input);
        }

        if (rule === 'subject') {
            if (trimmed === '') return setFieldError(input, 'Subject is required.');
            if (trimmed.length < 3) return setFieldError(input, 'Subject must be at least 3 characters.');
            return clearFieldError(input);
        }

        if (rule === 'message') {
            if (trimmed === '') return setFieldError(input, 'Message is required.');
            if (trimmed.length < 10) return setFieldError(input, 'Message must be at least 10 characters long.');
            return clearFieldError(input);
        }

        if (rule === 'required') {
            if (trimmed === '') return setFieldError(input, input.dataset.msg || 'This field is required.');
            return clearFieldError(input);
        }

        if (rule === 'price') {
            const num = parseFloat(val);
            if (trimmed === '' || Number.isNaN(num) || num <= 0) {
                return setFieldError(input, 'Price must be greater than zero.');
            }
            return clearFieldError(input);
        }

        if (rule === 'stock') {
            const num = Number(val);
            if (trimmed === '' || !Number.isInteger(num) || num < 0) {
                return setFieldError(input, 'Stock must be zero or greater.');
            }
            return clearFieldError(input);
        }

        if (rule === 'image-optional' || rule === 'image-required') {
            const file = input.files && input.files[0];
            if (!file) {
                if (rule === 'image-required') {
                    return setFieldError(input, 'Product image is required.');
                }
                input.classList.remove('is-invalid');
                return true;
            }
            const allowedTypes = ['image/jpeg', 'image/png', 'image/webp'];
            const allowedExt = /\.(jpe?g|png|webp)$/i;
            if (!allowedTypes.includes(file.type) && !allowedExt.test(file.name)) {
                return setFieldError(input, 'Only JPG, JPEG, PNG, and WEBP images are allowed.');
            }
            if (file.size > 2 * 1024 * 1024) {
                return setFieldError(input, 'Image size must not exceed 2MB.');
            }
            return clearFieldError(input);
        }

        return true;
    }

    function initFormValidation() {
        const forms = document.querySelectorAll('form.js-validate');
        forms.forEach(function (form) {
            const inputs = form.querySelectorAll('[data-validate]');
            inputs.forEach(function (input) {
                const evt = input.type === 'file' || input.tagName === 'SELECT' ? 'change' : 'blur';
                input.addEventListener(evt, function () {
                    validateField(input);
                });
            });

            form.addEventListener('submit', function (e) {
                let allValid = true;
                let firstInvalid = null;
                inputs.forEach(function (input) {
                    const ok = validateField(input);
                    if (!ok) {
                        allValid = false;
                        if (!firstInvalid) firstInvalid = input;
                    }
                });
                if (!allValid) {
                    e.preventDefault();
                    if (firstInvalid) firstInvalid.focus();
                }
            });
        });
    }

    function showToast(message, type = 'success') {
        let container = document.querySelector('.bv-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'bv-toast-container';
            document.body.appendChild(container);
        }

        const alertDiv = document.createElement('div');
        alertDiv.className = `alert alert-${type} shadow-lg mb-2 d-flex align-items-center justify-content-between gap-3`;
        alertDiv.role = 'alert';
        alertDiv.innerHTML = `<span>${escapeHtml(message)}</span><button type="button" class="btn-close btn-sm" aria-label="Close"></button>`;
        alertDiv.querySelector('.btn-close').addEventListener('click', () => alertDiv.remove());
        container.appendChild(alertDiv);
        setTimeout(() => alertDiv.remove(), 4000);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function updateCartBadge(count) {
        document.querySelectorAll('.js-cart-badge').forEach(function (badge) {
            badge.textContent = count;
        });
    }

    function initAjaxCart() {
        document.querySelectorAll('.js-add-to-cart-form').forEach(function (form) {
            form.addEventListener('submit', async function (e) {
                // Allow normal submit when user clicks "Buy Now"
                const submitter = e.submitter;
                if (submitter && submitter.value === 'buy') {
                    return;
                }
                e.preventDefault();

                const formData = new FormData(form);
                formData.append('ajax', '1');

                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    if (data.success) {
                        updateCartBadge(data.cart_count);
                        showToast(data.message || 'Product added to cart.', 'success');
                    } else {
                        showToast(data.message || 'Could not add product to cart.', 'danger');
                    }
                } catch (err) {
                    form.submit();
                }
            });
        });
    }

    function initAjaxNewsletter() {
        document.querySelectorAll('.js-newsletter-form').forEach(function (form) {
            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                const emailInput = form.querySelector('input[name="email"]');
                if (!validateField(emailInput)) {
                    return;
                }

                const formData = new FormData(form);
                try {
                    const res = await fetch(form.action, {
                        method: 'POST',
                        body: formData,
                        headers: { 'X-Requested-With': 'XMLHttpRequest' }
                    });
                    const data = await res.json();
                    showToast(data.message || 'Subscribed!', data.success ? 'success' : 'warning');
                    if (data.success) {
                        emailInput.value = '';
                        emailInput.classList.remove('is-valid');
                    }
                } catch (err) {
                    showToast('Unable to process subscription right now.', 'danger');
                }
            });
        });
    }

    function initTrustedBrandsCarousel() {
        const section = document.getElementById('trusted-brands');
        if (!section) return;

        const track = section.querySelector('.bv-brands-track');
        const prevBtn = section.querySelector('.bv-brands-prev');
        const nextBtn = section.querySelector('.bv-brands-next');
        if (!track || track.children.length < 2) return;

        let isAnimating = false;
        let isHovered = false;
        let autoTimer = null;
        const TRANSITION_STYLE = 'transform 0.65s cubic-bezier(0.25, 0.8, 0.25, 1)';

        function getStepWidth() {
            const first = track.firstElementChild;
            return first ? first.getBoundingClientRect().width : 0;
        }

        function stepNext() {
            if (isAnimating) return;
            const width = getStepWidth();
            if (width <= 0) return;

            isAnimating = true;
            track.style.transition = TRANSITION_STYLE;
            track.style.transform = `translateX(-${width}px)`;

            let done = false;
            function finish() {
                if (done) return;
                done = true;
                track.removeEventListener('transitionend', finish);
                track.style.transition = 'none';
                track.appendChild(track.firstElementChild);
                track.style.transform = 'translateX(0)';
                void track.offsetWidth;
                isAnimating = false;
            }

            track.addEventListener('transitionend', finish);
            setTimeout(finish, 750);
        }

        function stepPrev() {
            if (isAnimating) return;
            const width = getStepWidth();
            if (width <= 0) return;

            isAnimating = true;
            track.style.transition = 'none';
            track.insertBefore(track.lastElementChild, track.firstElementChild);
            track.style.transform = `translateX(-${width}px)`;
            void track.offsetWidth;

            track.style.transition = TRANSITION_STYLE;
            track.style.transform = 'translateX(0)';

            let done = false;
            function finish() {
                if (done) return;
                done = true;
                track.removeEventListener('transitionend', finish);
                track.style.transition = 'none';
                isAnimating = false;
            }

            track.addEventListener('transitionend', finish);
            setTimeout(finish, 750);
        }

        function startAutoPlay() {
            stopAutoPlay();
            if (isHovered || document.hidden) return;
            autoTimer = setInterval(stepNext, 2600);
        }

        function stopAutoPlay() {
            if (autoTimer) {
                clearInterval(autoTimer);
                autoTimer = null;
            }
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                stepNext();
                if (!isHovered) startAutoPlay();
            });
        }

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                stepPrev();
                if (!isHovered) startAutoPlay();
            });
        }

        section.addEventListener('mouseenter', function () {
            isHovered = true;
            stopAutoPlay();
        });

        section.addEventListener('mouseleave', function () {
            isHovered = false;
            startAutoPlay();
        });

        section.addEventListener('focusin', function () {
            isHovered = true;
            stopAutoPlay();
        });

        section.addEventListener('focusout', function () {
            isHovered = false;
            startAutoPlay();
        });

        document.addEventListener('visibilitychange', function () {
            if (document.hidden) {
                stopAutoPlay();
            } else if (!isHovered) {
                startAutoPlay();
            }
        });

        startAutoPlay();
    }

    document.addEventListener('DOMContentLoaded', function () {
        initFormValidation();
        initAjaxCart();
        initAjaxNewsletter();
        initTrustedBrandsCarousel();
    });
})();
