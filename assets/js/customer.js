/* Page 1: Customer - Get Token */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('tokenForm');
  const nameInput = document.getElementById('customerName');
  const serviceSelect = document.getElementById('serviceSelect');
  const mobileInput = document.getElementById('customerMobile');
  const nameError = document.getElementById('nameError');
  const serviceError = document.getElementById('serviceError');
  const mobileError = document.getElementById('mobileError');
  const tokenBox = document.getElementById('tokenSkyBox');
  const tokenNumberEl = document.getElementById('displayTokenNumber');
  const tokenMetaEl = document.getElementById('tokenBoxMeta');
  const proceedBtn = document.getElementById('proceedBtn');
  const generateBtn = document.getElementById('generateTokenBtn');
  const waitingStat = document.getElementById('customerWaitingStat');
  const formAlert = document.getElementById('customerFormAlert');

  let savedTokenNumber = null;

  function clearErrors() {
    if (nameError) nameError.textContent = '';
    if (serviceError) serviceError.textContent = '';
    if (mobileError) mobileError.textContent = '';
    if (formAlert) formAlert.style.display = 'none';
  }

  function validateForm() {
    clearErrors();
    let valid = true;
    const name = nameInput.value.trim();
    const service = serviceSelect.value.trim();
    const mobile = mobileInput ? mobileInput.value.trim() : '';

    if (name.length < 2) {
      nameError.textContent = 'Please enter your full name (at least 2 characters).';
      valid = false;
    }

    if (!service) {
      serviceError.textContent = 'Please select a hospitality service.';
      valid = false;
    }

    if (mobile !== '') {
      const digits = mobile.replace(/\D+/g, '');
      if (digits.length < 8 || digits.length > 15) {
        mobileError.textContent = 'Enter a valid mobile number with country code (e.g. +919876543210).';
        valid = false;
      }
    }

    return valid;
  }

  async function saveCustomerToken(navigateAfter) {
    if (!validateForm()) return;

    const btn = navigateAfter ? proceedBtn : generateBtn;
    const originalText = btn ? btn.innerHTML : '';
    if (proceedBtn) proceedBtn.disabled = true;
    if (generateBtn) generateBtn.disabled = true;
    if (btn) btn.textContent = 'Saving Token...';

    try {
      const data = await RoyalPalace.postJson('api/create_token.php', {
        customer_name: nameInput.value.trim(),
        service: serviceSelect.value.trim(),
        mobile_number: mobileInput ? mobileInput.value.trim() : '',
      });

      savedTokenNumber = data.token.token_number;
      tokenNumberEl.textContent = data.token.token_number;
      tokenBox.classList.remove('updated');
      void tokenBox.offsetWidth;
      tokenBox.classList.add('updated');

      if (tokenMetaEl) {
        tokenMetaEl.innerHTML =
          `<span>Guest: ${RoyalPalace.escapeHtml(data.token.customer_name)}</span>` +
          `<span>&bull;</span>` +
          `<span>${RoyalPalace.escapeHtml(data.token.service)}</span>` +
          `<span>&bull;</span>` +
          `<span>${RoyalPalace.escapeHtml(data.token.timing)}</span>`;
      }

      if (waitingStat && typeof data.waiting_count === 'number') {
        waitingStat.textContent = data.waiting_count;
      }

      RoyalPalace.showToast(`Token ${data.token.token_number} saved successfully!`, 'success');

      if (navigateAfter) {
        setTimeout(() => {
          window.location.href = data.redirect || 'admin.php';
        }, 650);
      } else {
        if (formAlert) {
          formAlert.className = 'alert alert-success';
          formAlert.textContent = `Token ${data.token.token_number} is confirmed for ${data.token.customer_name}! Click PROCEED below to continue to the Admin Dashboard.`;
          formAlert.style.display = 'flex';
        }
        if (proceedBtn) proceedBtn.disabled = false;
        if (generateBtn) {
          generateBtn.disabled = false;
          generateBtn.innerHTML = originalText;
        }
      }
    } catch (err) {
      if (formAlert) {
        formAlert.className = 'alert alert-error';
        formAlert.textContent = err.message || 'Unable to generate token.';
        formAlert.style.display = 'flex';
      }
      RoyalPalace.showToast(err.message || 'Unable to generate token.', 'error');
      if (proceedBtn) proceedBtn.disabled = false;
      if (generateBtn) generateBtn.disabled = false;
      if (btn) btn.innerHTML = originalText;
    }
  }

  if (generateBtn) {
    generateBtn.addEventListener('click', () => {
      saveCustomerToken(false);
    });
  }

  if (form) {
    form.addEventListener('submit', (ev) => {
      ev.preventDefault();
      // If token was already generated on this screen, go directly to Admin Dashboard without duplicating
      if (savedTokenNumber) {
        window.location.href = 'admin.php';
        return;
      }
      saveCustomerToken(true);
    });
  }
});
