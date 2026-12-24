// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Loads certificate images as they become ready, and handles sharing.
 *
 * @module      local_certimagegen/share
 * @copyright   2026 Rudraksh Batra <batra.rudraksh@gmail.com>
 * @license     http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

import {getString} from 'core/str';

/** @var {Number} First wait between two attempts to load an image, in milliseconds. */
const FIRST_DELAY = 3000;

/** @var {Number} Longest wait between two attempts. */
const MAX_DELAY = 30000;

/** @var {Number} Attempts before the preview is kept, about ten minutes in total. */
const MAX_ATTEMPTS = 24;

const setHref = (id, url) => {
    document.getElementById(id)?.setAttribute('href', url);
};

const toggleModal = (show) => {
    const modal = document.getElementById('shareModal');
    if (modal) {
        modal.style.display = show ? 'block' : 'none';
    }
};

const openModal = (url) => {
    const message = document.getElementById('attachmsg')?.value || '';
    const encodedUrl = encodeURIComponent(url);
    const encodedMessage = encodeURIComponent(message);

    setHref('fbook', `https://www.facebook.com/sharer.php?u=${encodedUrl}`);
    setHref('linked', `https://www.linkedin.com/sharing/share-offsite/?url=${encodedUrl}`);
    setHref('whatsapp', `https://wa.me/?text=${encodedMessage}%20${encodedUrl}`);
    setHref('twitterx', `https://twitter.com/share?text=${encodedMessage}&url=${encodedUrl}`);

    const shareLink = document.getElementById('shareLink');
    if (shareLink) {
        shareLink.value = url;
    }
    toggleModal(true);
};

const initShareButtons = async() => {
    // Loaded first: browsers only allow navigator.share() directly after a click.
    const title = await getString('certificateShareURL', 'local_certimagegen');

    document.querySelectorAll('.openShare').forEach((button) => {
        button.addEventListener('click', () => {
            const url = button.closest('.bottombtn')?.querySelector('.shareURL')?.value || '';
            if (!navigator.share) {
                openModal(url);
                return;
            }
            navigator.share({title, url}).catch((error) => {
                // AbortError means that the user closed the dialog.
                if (error.name !== 'AbortError') {
                    openModal(url);
                }
            });
        });
    });
};

const copyLink = async() => {
    const input = document.getElementById('shareLink');
    if (!input) {
        return;
    }
    input.select();
    try {
        await navigator.clipboard.writeText(input.value);
    } catch (error) {
        // The clipboard is not available on sites without HTTPS.
        document.execCommand('copy');
    }
};

const initModalControls = () => {
    const close = document.querySelector('#shareModal .close-btn');
    close?.addEventListener('click', () => toggleModal(false));
    close?.addEventListener('keydown', (event) => {
        if (event.key === 'Enter' || event.key === ' ') {
            event.preventDefault();
            toggleModal(false);
        }
    });
    document.getElementById('copyBtn')?.addEventListener('click', copyLink);
};

const initLockedDownloads = async() => {
    const message = await getString('generatingimage', 'local_certimagegen');

    document.querySelectorAll('.download-locked').forEach((link) => {
        link.addEventListener('click', () => {
            const preview = document.getElementById(`imgdata${link.dataset.cmid}`);
            if (!preview) {
                return;
            }
            const loader = document.createElement('div');
            loader.className = 'loader';
            const text = document.createElement('span');
            text.textContent = message;
            preview.replaceChildren(loader, text);

            // The download issues the certificate, so reload to show it as issued.
            setTimeout(() => window.location.reload(), 5000);
        });
    });
};

const loadImage = (image, attempt = 1) => {
    const loader = image.closest('.certimg')?.querySelector('.cert-loader');
    const url = `${image.dataset.issuedSrc}&ts=${Date.now()}`;
    const test = new Image();

    test.onload = () => {
        image.src = test.src;
        loader?.remove();
    };
    test.onerror = () => {
        if (attempt >= MAX_ATTEMPTS) {
            loader?.remove();
            return;
        }
        const delay = Math.min(FIRST_DELAY * attempt, MAX_DELAY);
        setTimeout(() => loadImage(image, attempt + 1), delay);
    };
    test.src = url;
};

/**
 * Set up the certificates page.
 */
export const init = () => {
    document.querySelectorAll('.cert-image[data-issued-src]').forEach((image) => loadImage(image));
    initModalControls();
    initShareButtons();
    initLockedDownloads();
};
