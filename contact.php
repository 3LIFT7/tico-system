<?php
$path_prefix = '';
$page_title = 'TICO | Contact Us';
$page_description = 'Get in touch with TICO for equipment inquiries, technical support, or partnership opportunities. Based in Khartoum, Sudan.';
$page_css = 'contact.css';
include_once 'includes/header.php';

// Prefill from the session when the visitor is signed in
$pf_name  = $_SESSION['full_name'] ?? ($_SESSION['username'] ?? '');
$pf_email = $_SESSION['email'] ?? '';
?>
<main class="site-content">

    <!-- Page banner -->
    <section class="page-title">
        <div class="container">
            <h1>Contact us</h1>
            <p>Questions about equipment, technical support, or a large-scale project? Our team is ready to help.</p>
        </div>
    </section>

    <!-- Contact info + form -->
    <section class="contact-section">
        <div class="container">
            <div class="contact-grid">

                <!-- Left: details -->
                <div class="contact-info">
                    <h2>Get in touch</h2>
                    <p class="contact-intro">
                        Whether you have a question about our equipment, need technical support, or want to
                        discuss a large-scale project, send us a message and we'll get back to you within
                        one business day.
                    </p>

                    <div class="contact-details">
                        <div class="contact-detail-item">
                            <div class="contact-detail-icon"><i class="fa-solid fa-building" aria-hidden="true"></i></div>
                            <div>
                                <strong>Company</strong>
                                <span>AL-Tarteel Investment Co. Ltd. (TICO)</span>
                            </div>
                        </div>
                        <div class="contact-detail-item">
                            <div class="contact-detail-icon"><i class="fa-solid fa-location-dot" aria-hidden="true"></i></div>
                            <div>
                                <strong>Location</strong>
                                <span>Khartoum, Sudan</span>
                            </div>
                        </div>
                        <div class="contact-detail-item">
                            <div class="contact-detail-icon"><i class="fa-solid fa-phone" aria-hidden="true"></i></div>
                            <div>
                                <strong>Phone</strong>
                                <a href="tel:+249123847221">+249 12 384 7221</a>
                            </div>
                        </div>
                        <div class="contact-detail-item">
                            <div class="contact-detail-icon"><i class="fa-solid fa-envelope" aria-hidden="true"></i></div>
                            <div>
                                <strong>Email</strong>
                                <a href="mailto:altarteelinvesment@gmail.com">altarteelinvesment@gmail.com</a>
                            </div>
                        </div>
                    </div>
                </div>



    <!-- Map -->
    <section class="map-section">
        <div class="container">
            <div class="map-frame">
                <iframe
                    src="https://www.google.com/maps/embed?pb=!1m14!1m12!1m3!1d18279.384791808076!2d32.51604551428447!3d15.604077601819835!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!5e0!3m2!1sen!2smy!4v1778171967285!5m2!1sen!2smy"
                    width="100%" height="420" style="border:0;" allowfullscreen=""
                    loading="lazy" referrerpolicy="no-referrer-when-downgrade"
                    title="TICO location in Khartoum, Sudan"></iframe>
            </div>
        </div>
    </section>
</main>

<script>
(function () {
    const form    = document.getElementById('contactForm');
    const alertEl = document.getElementById('contactAlert');
    const btn     = document.getElementById('contactSubmit');
    if (!form) return;

    const fields = {
        name:    { el: document.getElementById('cf_name'),    err: document.getElementById('err_name') },
        email:   { el: document.getElementById('cf_email'),   err: document.getElementById('err_email') },
        message: { el: document.getElementById('cf_message'), err: document.getElementById('err_message') },
    };

    function setError(key, show) {
        const f = fields[key];
        f.err.classList.toggle('is-visible', show);
        f.el.setAttribute('aria-invalid', show ? 'true' : 'false');
    }

    function validEmail(v) { return /^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(v); }

    function validate() {
        let ok = true, firstBad = null;
        const nameOk = fields.name.el.value.trim().length > 0;
        const emailOk = validEmail(fields.email.el.value.trim());
        const msgOk = fields.message.el.value.trim().length >= 10;
        setError('name', !nameOk);
        setError('email', !emailOk);
        setError('message', !msgOk);
        [['name', nameOk], ['email', emailOk], ['message', msgOk]].forEach(([k, good]) => {
            if (!good && !firstBad) firstBad = fields[k].el;
            if (!good) ok = false;
        });
        if (firstBad) firstBad.focus();
        return ok;
    }

    function showAlert(type, msg) {
        alertEl.className = 'form-alert is-visible ' + type;
        alertEl.innerHTML = '<i class="fa-solid ' +
            (type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation') +
            '" aria-hidden="true"></i><span>' + msg + '</span>';
    }
    function hideAlert() { alertEl.className = 'form-alert'; }

    // Clear a field's error as the user corrects it
    Object.keys(fields).forEach(k => {
        fields[k].el.addEventListener('input', () => {
            if (fields[k].err.classList.contains('is-visible')) setError(k, false);
        });
    });

    form.addEventListener('submit', e => {
        e.preventDefault();
        hideAlert();
        if (!validate()) return;

        const original = btn.innerHTML;
        btn.disabled = true;
        btn.innerHTML = '<i class="fa-solid fa-spinner fa-spin" aria-hidden="true"></i> Sending&hellip;';

        fetch('submit_contact.php', { method: 'POST', body: new FormData(form) })
            .then(r => r.json())
            .then(d => {
                if (d.status === 'success') {
                    showAlert('success', d.message);
                    form.reset();
                    alertEl.scrollIntoView({ behavior: 'smooth', block: 'center' });
                } else {
                    showAlert('error', d.message || 'Something went wrong. Please try again.');
                }
            })
            .catch(() => showAlert('error', 'Network error. Please check your connection and try again.'))
            .finally(() => { btn.disabled = false; btn.innerHTML = original; });
    });
})();
</script>

<?php include_once 'includes/footer.php'; ?>
