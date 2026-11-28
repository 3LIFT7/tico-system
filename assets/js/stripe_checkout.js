/**
 * ============================================================
 * TICO Stripe Payment Handler - assets/js/stripe_checkout.js
 * ============================================================
 * Separate cardNumber / cardExpiry / cardCvc Stripe Elements.
 * ============================================================
 */
(function () {
  'use strict';

  if (typeof Stripe === 'undefined') {
    console.error('[TICO Stripe] Stripe.js failed to load.');
    return;
  }

  if (!window.TICO_STRIPE_PK || window.TICO_STRIPE_PK.includes('YOUR_PUBLISHABLE_KEY')) {
    console.warn('[TICO Stripe] Publishable key not configured.');
    showConfigWarning();
    return;
  }

  // ── 1. Init ──────────────────────────────────────────────────────────────
  const stripe   = Stripe(window.TICO_STRIPE_PK);
  const elements = stripe.elements();

  const STYLE = {
    base: {
      fontSize:        '15px',
      fontFamily:      '"Inter","Helvetica Neue",Helvetica,sans-serif',
      color:           '#191919',
      fontWeight:      '400',
      letterSpacing:   '0.02em',
      '::placeholder': { color: '#b0b8c1' },
    },
    invalid: { color: '#dc2626', iconColor: '#dc2626' },
    complete: { color: '#16a34a' },
  };

  // Create each element
  const cardNumber = elements.create('cardNumber', { style: STYLE, showIcon: true });
  const cardExpiry = elements.create('cardExpiry', { style: STYLE });
  const cardCvc    = elements.create('cardCvc',    { style: STYLE });

  // Mount into the DOM
  cardNumber.mount('#stripe-card-number');
  cardExpiry.mount('#stripe-card-expiry');
  cardCvc.mount('#stripe-card-cvc');

  // ── 2. Real-time validation ──────────────────────────────────────────────
  const cardErrorEl = document.getElementById('stripe-card-error');

  [cardNumber, cardExpiry, cardCvc].forEach(el => {
    el.on('change', e => {
      if (e.error) showCardError(e.error.message);
      else         hideCardError();
    });
  });

  // ── 3. Form submission ───────────────────────────────────────────────────
  const form   = document.getElementById('checkoutForm');
  const payBtn = document.getElementById('stripe-pay-btn');

  if (!form || !payBtn) {
    console.error('[TICO Stripe] Missing #checkoutForm or #stripe-pay-btn');
    return;
  }

  payBtn.addEventListener('click', function () {
    form.dispatchEvent(new Event('submit', { cancelable: true, bubbles: true }));
  });

  form.addEventListener('submit', async function (e) {
    e.preventDefault();
    
    // Validate shipping address before Stripe
    const addrCombined = document.getElementById('shipping_address_combined');
    if (!addrCombined || !addrCombined.value || addrCombined.value.trim().length < 5) {
        showCardError('Please provide a valid shipping address.');
        setLoading(false);
        return;
    }

    setLoading(true);
    hideCardError();

    // Step 1 – create PaymentIntent on server
    let clientSecret;
    try {
      const res = await fetch('api/create_payment_intent.php', {
        method:  'POST',
        headers: { 'Content-Type': 'application/json' },
        body:    JSON.stringify({
          amount:     window.TICO_TOTAL_SEN || 0,
          currency:   'myr',
          order_type: window.TICO_ORDER_TYPE || 'direct',
          order_ref:  window.TICO_ORDER_REF  || '',
        }),
      });
      const data = await res.json();
      if (data.status !== 'success' || !data.clientSecret) {
        showCardError(data.message || 'Could not initiate payment. Please try again.');
        setLoading(false);
        return;
      }
      clientSecret = data.clientSecret;
    } catch (err) {
      showCardError('Network error. Please check your connection and try again.');
      setLoading(false);
      return;
    }

    // Step 2 – confirm card payment (use cardNumber element as the card source)
    const billingName =
      (document.getElementById('card-holder-name') || {}).value ||
      (document.querySelector('input[name="shipping_name"]') || {}).value ||
      'Customer';

    const { error, paymentIntent } = await stripe.confirmCardPayment(clientSecret, {
      payment_method: {
        card:             cardNumber,
        billing_details: { name: billingName },
      },
    });

    if (error) {
      showCardError(error.message);
      setLoading(false);
      return;
    }

    if (paymentIntent && paymentIntent.status === 'succeeded') {
      showSuccessMessage(paymentIntent.id);
      addHidden('stripe_payment_intent_id', paymentIntent.id);
      addHidden('payment_method',           'Credit Card');
      setTimeout(function () { form.submit(); }, 1800);
    }
  });

  // ── 4. Helpers ───────────────────────────────────────────────────────────
  function addHidden(name, value) {
    var el  = document.createElement('input');
    el.type  = 'hidden';
    el.name  = name;
    el.value = value;
    form.appendChild(el);
  }

  function setLoading(on) {
    payBtn.disabled = on;
    var spinner = payBtn.querySelector('.stripe-spinner');
    var text    = payBtn.querySelector('.btn-text');
    if (spinner) spinner.classList.toggle('visible', on);
    if (text)    text.style.opacity = on ? '0' : '1';
  }

  function showCardError(msg) {
    if (!cardErrorEl) return;
    cardErrorEl.innerHTML = '<i class="fa-solid fa-circle-exclamation"></i> ' + msg;
    cardErrorEl.classList.add('visible');
    cardErrorEl.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
  }

  function hideCardError() {
    if (cardErrorEl) cardErrorEl.classList.remove('visible');
  }

  function showSuccessMessage(id) {
    var el = document.getElementById('stripe-success-msg');
    if (!el) return;
    el.innerHTML =
      '<i class="fa-solid fa-circle-check"></i>' +
      '<h4>Payment Confirmed!</h4>' +
      '<p>Your payment was successful. Completing your order\u2026</p>' +
      '<small>Ref: ' + id + '</small>';
    el.classList.add('visible');
    payBtn.style.display = 'none';
  }

  function showConfigWarning() {
    var el = document.getElementById('stripe-card-number');
    if (el) el.innerHTML =
      '<div class="stripe-config-warn">' +
      '<i class="fa-solid fa-triangle-exclamation"></i> ' +
      'Stripe publishable key not configured. Add it to <code>.env</code>.' +
      '</div>';
  }

})();
