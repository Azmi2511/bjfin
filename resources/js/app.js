import './bootstrap';

import Alpine from 'alpinejs';

window.Alpine = Alpine;

Alpine.start();

/**
 * Terjemahan dan Penyesuaian Pesan Balon Validasi HTML5 Otomatis
 * Mengganti balon bawaan peramban (seperti "Please fill out this field")
 * dengan Bahasa Indonesia yang alami dan ramah pengguna, serta mendukung multi-bahasa.
 */
const html5ValidationMessages = {
    id: {
        valueMissing: {
            text: 'Isian ini wajib diisi.',
            select: 'Harap pilih salah satu opsi pada daftar.',
            checkbox: 'Harap centang pilihan ini untuk melanjutkan.',
            radio: 'Harap pilih salah satu opsi yang tersedia.',
            file: 'Harap pilih berkas untuk diunggah.',
        },
        typeMismatch: {
            email: 'Harap masukkan alamat email yang benar.',
            url: 'Harap masukkan alamat tautan URL yang benar.',
        },
        rangeUnderflow: (min) => `Nilai minimal yang diperbolehkan adalah ${min}.`,
        rangeOverflow: (max) => `Nilai maksimal yang diperbolehkan adalah ${max}.`,
        tooShort: (min) => `Harap isi minimal ${min} karakter.`,
        tooLong: (max) => `Maksimal karakter yang diperbolehkan adalah ${max}.`,
        patternMismatch: 'Format isian belum sesuai dengan ketentuan.',
        stepMismatch: 'Nilai yang dimasukkan tidak valid.',
        badInput: 'Harap masukkan nilai yang valid.',
        default: 'Isian ini belum valid.',
    },
    en: {
        valueMissing: {
            text: 'Please fill out this field.',
            select: 'Please select an item in the list.',
            checkbox: 'Please check this box if you want to proceed.',
            radio: 'Please select one of these options.',
            file: 'Please select a file.',
        },
        typeMismatch: {
            email: 'Please enter a valid email address.',
            url: 'Please enter a valid URL.',
        },
        rangeUnderflow: (min) => `Value must be greater than or equal to ${min}.`,
        rangeOverflow: (max) => `Value must be less than or equal to ${max}.`,
        tooShort: (min) => `Please enter at least ${min} characters.`,
        tooLong: (max) => `Please enter no more than ${max} characters.`,
        patternMismatch: 'Please match the requested format.',
        stepMismatch: 'Please enter a valid value.',
        badInput: 'Please enter a valid value.',
        default: 'This field is invalid.',
    },
};

function getFieldMessage(el, localeKey) {
    const localeDict = html5ValidationMessages[localeKey] || html5ValidationMessages.id;
    const validity = el.validity;

    if (!validity) {
        return '';
    }

    if (validity.valueMissing) {
        const tagName = el.tagName.toLowerCase();
        const type = (el.type || 'text').toLowerCase();

        if (tagName === 'select') {
            return localeDict.valueMissing.select;
        }
        if (type === 'checkbox') {
            return localeDict.valueMissing.checkbox;
        }
        if (type === 'radio') {
            return localeDict.valueMissing.radio;
        }
        if (type === 'file') {
            return localeDict.valueMissing.file;
        }
        return localeDict.valueMissing.text;
    }

    if (validity.typeMismatch) {
        const type = (el.type || '').toLowerCase();
        if (type === 'email') {
            return localeDict.typeMismatch.email;
        }
        if (type === 'url') {
            return localeDict.typeMismatch.url;
        }
        return localeDict.default;
    }

    if (validity.tooShort) {
        return localeDict.tooShort(el.getAttribute('minlength') || '');
    }

    if (validity.tooLong) {
        return localeDict.tooLong(el.getAttribute('maxlength') || '');
    }

    if (validity.rangeUnderflow) {
        return localeDict.rangeUnderflow(el.getAttribute('min') || '');
    }

    if (validity.rangeOverflow) {
        return localeDict.rangeOverflow(el.getAttribute('max') || '');
    }

    if (validity.patternMismatch) {
        return localeDict.patternMismatch;
    }

    if (validity.stepMismatch || validity.badInput) {
        return localeDict.badInput;
    }

    return localeDict.default;
}

// Inisialisasi event listener penanganan validasi balon HTML5
if (typeof document !== 'undefined') {
    document.addEventListener(
        'invalid',
        function (event) {
            const el = event.target;
            if (!el || typeof el.setCustomValidity !== 'function') {
                return;
            }

            const activeLocale = (document.documentElement.lang || 'id').toLowerCase().startsWith('en')
                ? 'en'
                : 'id';

            const customMsg = getFieldMessage(el, activeLocale);
            if (customMsg) {
                el.setCustomValidity(customMsg);
            }
        },
        true
    );

    // Reset validasi kustom saat pengguna mulai mengetik atau mengubah pilihan
    const clearCustomValidity = function (event) {
        const el = event.target;
        if (el && typeof el.setCustomValidity === 'function') {
            el.setCustomValidity('');
        }
    };

    document.addEventListener('input', clearCustomValidity, true);
    document.addEventListener('change', clearCustomValidity, true);
}
