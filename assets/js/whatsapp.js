/* Page 4: WhatsApp Alert Message */
document.addEventListener('DOMContentLoaded', () => {
  const form = document.getElementById('whatsappForm');
  const selector = document.getElementById('tokenSelector');
  const nameInput = document.getElementById('waCustomerName');
  const mobileInput = document.getElementById('waMobileNumber');
  const tokenHidden = document.getElementById('waTokenNumber');
  const timingHidden = document.getElementById('waTiming');
  const tokenBannerVal = document.getElementById('waTokenBannerVal');
  const tokenBannerTime = document.getElementById('waTokenBannerTime');
  const previewEl = document.getElementById('waMessagePreview');
  const sendBtn = document.getElementById('sendWaBtn');
  const cloudBtn = document.getElementById('sendCloudBtn');
  const resultBox = document.getElementById('waResultBox');
  const nameErr = document.getElementById('waNameError');
  const mobileErr = document.getElementById('waMobileError');

  function buildMessage(token, timing) {
    return `Dear Customer,\n\nYour token number is ${token}.\n\nPlease wait. We will notify you when your turn arrives.\n\nThank you for choosing Royal Palace!\n\nTime: ${timing}`;
  }

  function updatePreview() {
    const token = tokenHidden.value.trim() || 'A012';
    const timing = timingHidden.value.trim() || '11:30 AM';
    if (tokenBannerVal) tokenBannerVal.textContent = token;
    if (tokenBannerTime) tokenBannerTime.textContent = timing;
    if (previewEl) previewEl.textContent = buildMessage(token, timing);
  }

  if (selector) {
    selector.addEventListener('change', () => {
      const opt = selector.options[selector.selectedIndex];
      if (!opt || !opt.value) return;
      tokenHidden.value = opt.dataset.token || '';
      nameInput.value = opt.dataset.name || '';
      mobileInput.value = opt.dataset.mobile || '';
      timingHidden.value = opt.dataset.timing || '';
      updatePreview();
    });
  }

  function validateInputs() {
    nameErr.textContent = '';
    mobileErr.textContent = '';
    let valid = true;
    const name = nameInput.value.trim();
    const mobile = mobileInput.value.trim();
    const digits = mobile.replace(/\D+/g, '');

    if (name.length < 2) {
      nameErr.textContent = 'Please enter the customer name.';
      valid = false;
    }
    if (!mobile || digits.length < 8 || digits.length > 15) {
      mobileErr.textContent = 'Enter a valid mobile number with country code (e.g. +919876543210).';
      valid = false;
    }
    return valid;
  }

  if (form) {
    form.addEventListener('submit', async (ev) => {
      ev.preventDefault();
      if (!validateInputs()) return;

      const orig = sendBtn.innerHTML;
      sendBtn.disabled = true;
      sendBtn.textContent = 'Preparing WhatsApp...';

      try {
        const data = await RoyalPalace.postJson('api/log_whatsapp.php', {
          customer_name: nameInput.value.trim(),
          mobile_number: mobileInput.value.trim(),
          token_number: tokenHidden.value.trim(),
          timing: timingHidden.value.trim(),
        });

        RoyalPalace.showToast(data.message || 'Opening WhatsApp!', 'success');

        if (resultBox) {
          resultBox.style.display = 'block';
          resultBox.className = 'wa-result-box';
          resultBox.innerHTML =
            `WhatsApp message prepared for <strong>${RoyalPalace.escapeHtml(data.mobile_number)}</strong> (Token <strong>${RoyalPalace.escapeHtml(tokenHidden.value)}</strong>). ` +
            `<a href="${RoyalPalace.escapeHtml(data.whatsapp_url)}" target="_blank" rel="noopener noreferrer">Click here if WhatsApp did not open automatically &rarr;</a>`;
        }

        window.open(data.whatsapp_url, '_blank', 'noopener,noreferrer');
      } catch (err) {
        RoyalPalace.showToast(err.message || 'Could not send message.', 'error');
        if (resultBox) {
          resultBox.style.display = 'block';
          resultBox.className = 'alert alert-error';
          resultBox.textContent = err.message || 'Could not send message.';
        }
      } finally {
        sendBtn.disabled = false;
        sendBtn.innerHTML = orig;
      }
    });
  }

  if (cloudBtn) {
    cloudBtn.addEventListener('click', async () => {
      if (!validateInputs()) return;
      const orig = cloudBtn.textContent;
      cloudBtn.disabled = true;
      cloudBtn.textContent = 'Sending via Cloud API...';
      try {
        const data = await RoyalPalace.postJson('api/send_whatsapp_api.php', {
          customer_name: nameInput.value.trim(),
          mobile_number: mobileInput.value.trim(),
          token_number: tokenHidden.value.trim(),
          timing: timingHidden.value.trim(),
        });
        RoyalPalace.showToast(data.message || 'Sent via Cloud API!', 'success');
        if (resultBox) {
          resultBox.style.display = 'block';
          resultBox.className = 'wa-result-box';
          resultBox.textContent = data.message;
        }
      } catch (err) {
        RoyalPalace.showToast(err.message || 'Cloud API error.', 'error');
        if (resultBox) {
          resultBox.style.display = 'block';
          resultBox.className = 'alert alert-error';
          resultBox.textContent = err.message || 'Cloud API error.';
        }
      } finally {
        cloudBtn.disabled = false;
        cloudBtn.textContent = orig;
      }
    });
  }

  updatePreview();
});
