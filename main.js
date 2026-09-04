const menuBtn = document.getElementById("menu-btn");
const navLinks = document.getElementById("nav-links");
const menuBtnIcon = menuBtn.querySelector("i");

menuBtn.addEventListener("click", (e) => {
  navLinks.classList.toggle("open");

  const isOpen = navLinks.classList.contains("open");
  menuBtnIcon.setAttribute("class", isOpen ? "ri-close-line" : "ri-menu-line");
});

navLinks.addEventListener("click", (e) => {
  navLinks.classList.remove("open");
  menuBtnIcon.setAttribute("class", "ri-menu-line");
});

const navSearch = document.getElementById("nav-search");

navSearch.addEventListener("click", (e) => {
  navSearch.classList.toggle("open");
});

const scrollRevealOption = {
  distance: "50px",
  origin: "bottom",
  duration: 1000,
};

ScrollReveal().reveal(".header__image img", {
  ...scrollRevealOption,
  origin: "right",
});
ScrollReveal().reveal(".header__content div", {
  duration: 1000,
  delay: 500,
});
ScrollReveal().reveal(".header__content h1", {
  ...scrollRevealOption,
  delay: 1000,
});
ScrollReveal().reveal(".header__content p", {
  ...scrollRevealOption,
  delay: 1500,
});

ScrollReveal().reveal(".deals__card", {
  ...scrollRevealOption,
  interval: 500,
});

ScrollReveal().reveal(".about__image img", {
  ...scrollRevealOption,
  origin: "right",
});
ScrollReveal().reveal(".about__card", {
  duration: 1000,
  interval: 500,
  delay: 500,
});

const swiper = new Swiper(".swiper", {
  loop: true,
});

// Category dropdown functionality
function toggleDropdown(category) {
  const dropdown = document.getElementById(`${category}-dropdown`);
  const allDropdowns = document.querySelectorAll('.dropdown-content');
  
  // Close all other dropdowns
  allDropdowns.forEach(dd => {
    if (dd !== dropdown) {
      dd.classList.remove('show');
    }
  });
  
  // Toggle the clicked dropdown
  dropdown.classList.toggle('show');
}

// Filter products by category
function filterProducts(category) {
  // Update URL with the selected category
  const currentUrl = new URL(window.location);
  currentUrl.searchParams.set('category', category);
  window.location.href = currentUrl.toString();
}

// Close dropdowns when clicking outside
document.addEventListener('click', function(event) {
  const dropdowns = document.querySelectorAll('.dropdown-content');
  const categoryBtns = document.querySelectorAll('.category-btn');
  
  let clickedInside = false;
  
  categoryBtns.forEach(btn => {
    if (btn.contains(event.target)) {
      clickedInside = true;
    }
  });
  
  dropdowns.forEach(dropdown => {
    if (dropdown.contains(event.target)) {
      clickedInside = true;
    }
  });
  
  if (!clickedInside) {
    dropdowns.forEach(dropdown => {
      dropdown.classList.remove('show');
    });
  }
});

// Order Modal Functions
function openOrderModal(productName, price, productId, stock = 1, status = 'active') {
  if (String(status).toLowerCase() === 'disabled') {
    alert('This product is currently disabled and cannot be ordered.');
    return;
  }
  if (Number(stock) <= 0) {
    alert('This product is out of stock.');
    return;
  }
  const modal = document.getElementById('orderModal');
  const modalProductName = document.getElementById('modalProductName');
  const productNameInput = document.getElementById('productName');
  const productIdInput = document.getElementById('productId');
  const productPriceInput = document.getElementById('productPrice');
  
  modalProductName.textContent = productName;
  productNameInput.value = productName;
  productIdInput.value = String(productId);
  productPriceInput.value = `₱${price.toFixed(2)}`;
  productPriceDisplay.value = `₱${price.toFixed(2)}`;
  
  modal.style.display = 'block';
  document.body.style.overflow = 'hidden';
}

function closeOrderModal() {
  const modal = document.getElementById('orderModal');
  modal.style.display = 'none';
  document.body.style.overflow = 'auto';
  
  // Reset form
  document.getElementById('orderForm').reset();
}

// Close modal when clicking outside
window.onclick = function(event) {
  const modal = document.getElementById('orderModal');
  if (event.target === modal) {
    closeOrderModal();
  }
}

// Improved Alert System
class AlertSystem {
    constructor() {
        this.container = this.getOrCreateContainer();
        this.alerts = [];
    }

    getOrCreateContainer() {
        let container = document.getElementById('alertContainer');
        if (!container) {
            container = document.createElement('div');
            container.id = 'alertContainer';
            container.className = 'alert-container';
            document.body.appendChild(container);
        }
        return container;
    }

    show(type, title, message, duration = 5000) {
        const alert = this.createAlert(type, title, message);
        this.container.appendChild(alert);
        this.alerts.push(alert);

        // Trigger animation
        setTimeout(() => {
            alert.classList.add('show');
        }, 100);

        // Auto remove after duration
        if (duration > 0) {
            setTimeout(() => {
                this.hide(alert);
            }, duration);
        }

        return alert;
    }

    createAlert(type, title, message) {
        const alert = document.createElement('div');
        alert.className = `alert alert-${type}`;
        
        const iconMap = {
            success: 'ri-check-line',
            error: 'ri-error-warning-line',
            warning: 'ri-alert-line',
            info: 'ri-information-line'
        };

        alert.innerHTML = `
            <i class="alert-icon ${iconMap[type] || iconMap.info}"></i>
            <div class="alert-content">
                <div class="alert-title">${title}</div>
                <div class="alert-message">${message}</div>
            </div>
            <button class="alert-close" onclick="alertSystem.hide(this.parentElement)">
                <i class="ri-close-line"></i>
            </button>
        `;

        return alert;
    }

    hide(alert) {
        if (!alert) return;
        
        alert.classList.add('hide');
        setTimeout(() => {
            if (alert.parentElement) {
                alert.parentElement.removeChild(alert);
            }
            const index = this.alerts.indexOf(alert);
            if (index > -1) {
                this.alerts.splice(index, 1);
            }
        }, 300);
    }

    hideAll() {
        this.alerts.forEach(alert => this.hide(alert));
    }
}

// Initialize alert system globally
const alertSystem = new AlertSystem();

// Add to cart function
function addToCart() {
  console.log('addToCart function called');
  const form = document.getElementById('orderForm');
  
  if (!form) {
    console.error('Order form not found!');
    alertSystem.show('error', 'Error', 'Order form not found.');
    return;
  }
  // Client-side validation: ensure all required fields are filled
  const requiredFieldIds = ['size', 'quantity', 'paymentMethod', 'phoneNumber', 'email', 'productId'];
  let firstInvalid = null;
  requiredFieldIds.forEach(id => {
    const el = document.getElementById(id);
    if (!el) return;
    const value = (el.value || '').trim();
    const isNumberField = el.type === 'number';
    const invalid = isNumberField ? !(Number(value) > 0) : value === '';
    el.classList.remove('input-error');
    if (invalid) {
      el.classList.add('input-error');
      if (!firstInvalid) firstInvalid = el;
    }
  });

  if (firstInvalid) {
    alertSystem.show('warning', 'Complete all details', 'Please fill out all required fields in the form.', 5000);
    firstInvalid.focus();
    return;
  }

  // Basic email/phone sanity checks
  const email = document.getElementById('email')?.value || '';
  const phone = document.getElementById('phoneNumber')?.value || '';
  const emailOk = /.+@.+\..+/.test(email);
  const phoneOk = /[0-9]{7,}/.test(phone.replace(/[^0-9]/g, ''));
  if (!emailOk || !phoneOk) {
    if (!emailOk) document.getElementById('email')?.classList.add('input-error');
    if (!phoneOk) document.getElementById('phoneNumber')?.classList.add('input-error');
    alertSystem.show('warning', 'Invalid contact details', 'Please enter a valid email and phone number.', 5000);
    return;
  }

  const paymentMethod = form.elements['paymentMethod'].value;
  console.log('Payment method selected:', paymentMethod);
  
  if (paymentMethod === 'GCash') {
    // For GCash, create order as pending and let user pay from cart
    console.log('GCash payment selected - creating pending order');
    // Continue with normal form submission but payment will be pending
  }

  const formData = new FormData(form);
  
  // Add action to indicate this is an add to cart request
  formData.append('action', 'add_to_cart');
  
  const submitBtn = document.querySelector('.btn-primary');
  const originalText = submitBtn.textContent;
  submitBtn.textContent = 'Adding...';
  submitBtn.disabled = true;
  
  fetch('process_order.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      closeOrderModal();
      alertSystem.show('success', 'Success!', 'Product added to cart successfully!');
      // Optionally redirect to cart page
      // window.location.href = 'cart.php';
    } else if (data.login_required) {
      // Handle login required
      closeOrderModal();
      showLoginRequiredAlert();
    } else if (data.stock_error) {
      // Handle stock availability errors
      alertSystem.show('warning', 'Stock Unavailable', data.message, 8000);
      
      // If available stock is provided, update the quantity field
      if (data.available_stock !== undefined) {
        const quantityField = document.getElementById('quantity');
        if (quantityField) {
          quantityField.max = data.available_stock;
          quantityField.value = Math.min(quantityField.value, data.available_stock);
          quantityField.style.border = '2px solid #ffc107';
          quantityField.style.background = '#fff3cd';
        }
      }
    } else {
      alertSystem.show('error', 'Error!', data.message || 'Failed to add product to cart.');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alertSystem.show('error', 'Error!', 'An error occurred while adding to cart.');
  })
  .finally(() => {
    submitBtn.textContent = originalText;
    submitBtn.disabled = false;
  });
}

// Show login required alert with action buttons
function showLoginRequiredAlert() {
  const alertHtml = `
    <div class="login-alert-overlay" id="loginAlertOverlay">
      <div class="login-alert-modal">
        <div class="login-alert-header">
          <i class="ri-lock-line"></i>
          <h3>Login Required</h3>
        </div>
        <div class="login-alert-content">
          <p>You need to be logged in to add items to your cart. Please sign in to your student account to continue shopping.</p>
        </div>
        <div class="login-alert-actions">
          <button class="btn btn-secondary" onclick="closeLoginAlert()">
            <i class="ri-close-line"></i>
            Cancel
          </button>
          <button class="btn btn-primary" onclick="redirectToLogin()">
            <i class="ri-login-box-line"></i>
            Sign In
          </button>
        </div>
      </div>
    </div>
  `;
  
  document.body.insertAdjacentHTML('beforeend', alertHtml);
  
  // Add event listener to close on overlay click
  document.getElementById('loginAlertOverlay').addEventListener('click', function(e) {
    if (e.target === this) {
      closeLoginAlert();
    }
  });
}

function closeLoginAlert() {
  const overlay = document.getElementById('loginAlertOverlay');
  if (overlay) {
    overlay.remove();
  }
}

function redirectToLogin() {
  window.location.href = 'student-login.php';
}

// GCash Payment Functions
let currentOrderData = null;

function openGcashModal(orderData) {
  console.log('Opening GCash modal with data:', orderData);
  currentOrderData = orderData;
  
  // Calculate total amount
  const quantity = parseInt(orderData.quantity);
  const price = parseFloat(orderData.productPrice.replace(/[^0-9.]/g, ''));
  const totalAmount = price * quantity;
  
  // Generate random reference number
  const refNumber = 'REF-' + Math.random().toString(36).substr(2, 6).toUpperCase();
  
  // Wait for DOM to be ready
  setTimeout(() => {
    // Update modal content
    const gcashModal = document.getElementById('gcashModal');
    const gcashAmount = document.getElementById('gcashAmount');
    const gcashRef = document.getElementById('gcashRef');
    const gcashPhoneInput = document.getElementById('gcashPhoneInput');
    
    console.log('GCash modal element:', gcashModal);
    
    if (!gcashModal) {
      console.error('GCash modal not found! Available modals:', 
        Array.from(document.querySelectorAll('.modal')).map(m => m.id));
      alertSystem.show('error', 'Error', 'GCash modal not found. Please refresh the page.');
      return;
    }
    
    if (gcashAmount) gcashAmount.textContent = '₱' + totalAmount.toFixed(2);
    if (gcashRef) gcashRef.textContent = refNumber;
    if (gcashPhoneInput) gcashPhoneInput.value = '';
    
    // Close order modal first
    closeOrderModal();
    
    // Show GCash modal with proper display and z-index
    gcashModal.style.display = 'flex';
    gcashModal.style.zIndex = '10000';
    document.body.style.overflow = 'hidden';
    
    console.log('GCash modal display set to:', gcashModal.style.display);
    console.log('GCash modal computed style:', window.getComputedStyle(gcashModal).display);
  }, 100);
}

function closeGcashModal() {
  const gcashModal = document.getElementById('gcashModal');
  if (gcashModal) {
    gcashModal.style.display = 'none';
  }
  document.body.style.overflow = 'auto';
  currentOrderData = null;
}

// New function for cart page GCash payment
function openGcashPayment(orderId, productName, totalAmount, event) {
  console.log('openGcashPayment called with:', { orderId, productName, totalAmount });
  
  if (event) {
    event.stopPropagation();
  }
  
  // Store order data for payment processing
  currentOrderData = {
    orderId: orderId,
    productName: productName,
    totalAmount: totalAmount
  };
  
  console.log('currentOrderData set to:', currentOrderData);
  
  // Generate reference number
  const refNumber = 'REF-' + Math.random().toString(36).substr(2, 6).toUpperCase();
  
  // Update modal content
  const gcashModal = document.getElementById('gcashModal');
  console.log('gcashModal element:', gcashModal);
  
  if (!gcashModal) {
    console.error('GCash modal not found! Available elements with modal class:', 
      Array.from(document.querySelectorAll('.modal')).map(m => ({ id: m.id, display: m.style.display })));
    alert('GCash payment system not available. Please refresh the page.');
    return;
  }
  
  const gcashAmount = document.getElementById('gcashAmount');
  const gcashRef = document.getElementById('gcashRef');
  const gcashProduct = document.getElementById('gcashProduct');
  const gcashPhoneInput = document.getElementById('gcashPhoneInput');
  
  console.log('Modal elements found:', { gcashAmount, gcashRef, gcashProduct, gcashPhoneInput });
  
  if (gcashAmount) gcashAmount.textContent = '₱' + totalAmount.toFixed(2);
  if (gcashRef) gcashRef.textContent = refNumber;
  if (gcashProduct) gcashProduct.textContent = productName;
  if (gcashPhoneInput) gcashPhoneInput.value = '';
  
  // Show GCash modal
  gcashModal.style.display = 'flex';
  gcashModal.style.zIndex = '10000';
  document.body.style.overflow = 'hidden';
  
  console.log('GCash modal display set to:', gcashModal.style.display);
  console.log('GCash payment modal should be visible now');
}

// Make sure the function is available globally
window.openGcashPayment = openGcashPayment;

function proceedGcashPayment() {
  const phoneNumber = document.getElementById('gcashPhoneInput').value;
  
  // Validate phone number
  if (!phoneNumber || phoneNumber.length !== 11 || !phoneNumber.startsWith('09')) {
    alertSystem.show('error', 'Invalid Phone Number', 'Please enter a valid 11-digit GCash mobile number starting with 09.');
    return;
  }
  
  // Send OTP to GCash number
  const formData = new FormData();
  formData.append('action', 'send_otp');
  formData.append('gcash_number', phoneNumber);
  
  // Show loading state
  const proceedBtn = document.querySelector('#gcashModal .btn-primary');
  const originalText = proceedBtn.textContent;
  proceedBtn.textContent = 'Sending OTP...';
  proceedBtn.disabled = true;
  
  fetch('gcash_payment.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      // Hide GCash modal and show OTP modal
      document.getElementById('gcashModal').style.display = 'none';
      
      // Format phone number for display
      const formattedPhone = phoneNumber.replace(/(\d{4})(\d{3})(\d{4})/, '$1 $2 $3');
      document.getElementById('otpPhoneDisplay').textContent = formattedPhone;
      document.getElementById('otpInput').value = '';
      
      // Store phone number for verification
      window.currentGcashNumber = phoneNumber;
      
      // Show OTP modal
      document.getElementById('otpModal').style.display = 'flex';
      
      // Show success message with demo OTP (remove in production)
      let message = 'A 6-digit verification code has been sent to your GCash mobile number.';
      if (data.demo_otp) {
        message += ` Demo OTP: ${data.demo_otp}`;
      }
      alertSystem.show('success', 'OTP Sent', message, 5000);
    } else {
      alertSystem.show('error', 'Error', data.message || 'Failed to send OTP');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alertSystem.show('error', 'Error', 'Failed to send OTP. Please try again.');
  })
  .finally(() => {
    proceedBtn.textContent = originalText;
    proceedBtn.disabled = false;
  });
}

function closeOtpModal() {
  document.getElementById('otpModal').style.display = 'none';
  document.body.style.overflow = 'auto';
}

function verifyGcashOtp() {
  const otpCode = document.getElementById('otpInput').value;
  
  // Validate OTP format
  if (!otpCode || otpCode.length !== 6 || !/^\d{6}$/.test(otpCode)) {
    alertSystem.show('error', 'Invalid OTP', 'Please enter a valid 6-digit OTP code.');
    return;
  }
  
  // Verify OTP with backend
  const formData = new FormData();
  formData.append('action', 'verify_otp');
  formData.append('gcash_number', window.currentGcashNumber);
  formData.append('otp_code', otpCode);
  
  // Show loading state
  const verifyBtn = document.querySelector('#otpModal .btn-primary');
  const originalText = verifyBtn.textContent;
  verifyBtn.textContent = 'Verifying...';
  verifyBtn.disabled = true;
  
  fetch('gcash_payment.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      // Close OTP modal
      document.getElementById('otpModal').style.display = 'none';
      
      // Show payment processing
      alertSystem.show('success', 'OTP Verified', 'Processing your GCash payment...', 2000);
      
      // Process payment after short delay
      setTimeout(() => {
        processGcashPayment();
      }, 2000);
    } else {
      alertSystem.show('error', 'Verification Failed', data.message || 'Invalid OTP code');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alertSystem.show('error', 'Error', 'Verification failed. Please try again.');
  })
  .finally(() => {
    verifyBtn.textContent = originalText;
    verifyBtn.disabled = false;
  });
}

function processGcashPayment() {
  const formData = new FormData();
  formData.append('action', 'process_payment');
  
  // Check if this is from cart (has orderId) or from products page (has productId)
  if (currentOrderData.orderId) {
    // Payment from cart - existing order
    formData.append('order_id', currentOrderData.orderId);
  } else {
    // Payment from products page - new order
    formData.append('product_id', currentOrderData.productId);
    formData.append('quantity', currentOrderData.quantity);
    formData.append('size', currentOrderData.size);
    formData.append('total_amount', currentOrderData.quantity * parseFloat(currentOrderData.productPrice.replace(/[^0-9.]/g, '')));
    formData.append('phone_number', currentOrderData.phoneNumber);
    formData.append('email', currentOrderData.email);
  }

  fetch('gcash_payment.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      closeOtpModal();
      alertSystem.show('success', 'Payment Successful!', 
        `Order #${data.order_id} has been paid successfully. Reference: ${data.payment_reference}`, 5000);
      
      // Redirect to cart after a short delay
      setTimeout(() => {
        window.location.href = 'cart.php';
      }, 2000);
    } else {
      alertSystem.show('error', 'Payment Failed', data.message);
    }
  })
  .catch(error => {
    console.error('Payment error:', error);
    alertSystem.show('error', 'Payment Error', 'An error occurred while processing payment');
  });
}

function resendOtp() {
  if (!window.currentGcashNumber) {
    alertSystem.show('error', 'Error', 'No GCash number found. Please start over.');
    return;
  }
  
  // Send new OTP
  const formData = new FormData();
  formData.append('action', 'send_otp');
  formData.append('gcash_number', window.currentGcashNumber);
  
  // Show loading state
  const resendBtn = document.querySelector('#otpModal .btn-outline-secondary');
  if (resendBtn) {
    resendBtn.textContent = 'Sending...';
    resendBtn.disabled = true;
  }
  
  fetch('gcash_payment.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      let message = 'A new verification code has been sent to your GCash mobile number.';
      if (data.demo_otp) {
        message += ` Demo OTP: ${data.demo_otp}`;
      }
      alertSystem.show('success', 'OTP Resent', message, 5000);
    } else {
      alertSystem.show('error', 'Error', data.message || 'Failed to resend OTP');
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alertSystem.show('error', 'Error', 'Failed to resend OTP. Please try again.');
  })
  .finally(() => {
    if (resendBtn) {
      resendBtn.textContent = 'Resend OTP';
      resendBtn.disabled = false;
    }
  });
}

// User Type Selection and Login Functions
function openUserTypeModal() {
  const modal = document.getElementById('userTypeModal');
  modal.style.display = 'block';
  document.body.style.overflow = 'hidden';
}

function closeUserTypeModal() {
  const modal = document.getElementById('userTypeModal');
  modal.style.display = 'none';
  document.body.style.overflow = 'auto';
}

function selectUserType(userType) {
  if (userType === 'admin') {
    closeUserTypeModal();
    openAdminPinModal();
  } else if (userType === 'student') {
    closeUserTypeModal();
    window.location.href = 'student-login.php';
  }
}

function openAdminPinModal() {
  const modal = document.getElementById('adminPinModal');
  modal.style.display = 'block';
  document.body.style.overflow = 'hidden';
  
  // Focus on PIN input
  setTimeout(() => {
    document.getElementById('adminPin').focus();
  }, 100);
}

function closeAdminPinModal() {
  const modal = document.getElementById('adminPinModal');
  modal.style.display = 'none';
  document.body.style.overflow = 'auto';
  
  // Clear PIN input
  document.getElementById('adminPin').value = '';
}

function verifyAdminPin() {
  const pin = document.getElementById('adminPin').value;
  
  if (!pin) {
    alert('Please enter a PIN.');
    return;
  }
  
  // Show loading state
  const verifyBtn = document.querySelector('#adminPinModal .btn-primary');
  const originalText = verifyBtn.textContent;
  verifyBtn.textContent = 'Verifying...';
  verifyBtn.disabled = true;
  
  // Create form data for the request
  const formData = new FormData();
  formData.append('pin', pin);
  
  // Make AJAX request to verify PIN
  fetch('verify_admin_pin.php', {
    method: 'POST',
    body: formData
  })
  .then(response => response.json())
  .then(data => {
    if (data.success) {
      // PIN is correct
      closeAdminPinModal();
      console.log('PIN verified successfully, redirecting to admin-login.php');
      // Use a small delay to ensure the modal closes before redirecting
      setTimeout(() => {
        window.location.href = 'admin-login.php';
      }, 100);
    } else {
      // PIN is incorrect
      alert(data.message || 'Incorrect PIN. Please try again.');
      document.getElementById('adminPin').value = '';
      document.getElementById('adminPin').focus();
    }
  })
  .catch(error => {
    console.error('Error:', error);
    alert('An error occurred while verifying the PIN. Please try again.');
  })
  .finally(() => {
    // Reset button state
    verifyBtn.textContent = originalText;
    verifyBtn.disabled = false;
  });
}

// Handle PIN input with Enter key
document.addEventListener('DOMContentLoaded', function() {
  const adminPinInput = document.getElementById('adminPin');
  if (adminPinInput) {
    adminPinInput.addEventListener('keypress', function(e) {
      if (e.key === 'Enter') {
        verifyAdminPin();
      }
    });
  }
  
  // Admin login form handling
  const adminLoginForm = document.getElementById('adminLoginForm');
  if (adminLoginForm) {
    adminLoginForm.addEventListener('submit', function(e) {
      const username = document.getElementById('adminUsername').value.trim();
      const password = document.getElementById('adminPassword').value.trim();
      if (!username || !password) {
        e.preventDefault();
        alertSystem.show('warning', 'Missing fields', 'Please enter both username and password.');
      }
    });
  }
  
  // Student login form handling
  const studentLoginForm = document.getElementById('studentLoginForm');
  if (studentLoginForm) {
    studentLoginForm.addEventListener('submit', function(e) {
      const studentId = document.getElementById('studentId').value.trim();
      const password = document.getElementById('studentPassword').value.trim();
      if (!studentId || !password) {
        e.preventDefault();
        alertSystem.show('warning', 'Missing fields', 'Please enter both student ID and password.');
      }
    });
  }
  
  // Forgot password form handling
  const forgotPasswordForm = document.getElementById('forgotPasswordForm');
  if (forgotPasswordForm) {
    forgotPasswordForm.addEventListener('submit', function(e) {
      const email = document.getElementById('email').value.trim();
      if (!/.+@.+\..+/.test(email)) {
        e.preventDefault();
        alertSystem.show('warning', 'Invalid email', 'Please enter a valid email address.');
      }
    });
  }
  
  // Create account form handling
  const createAccountForm = document.getElementById('createAccountForm');
  if (createAccountForm) {
    createAccountForm.addEventListener('submit', function(e) {
      const name = document.getElementById('name')?.value.trim();
      const studentId = document.getElementById('studentId')?.value.trim();
      const email = document.getElementById('email')?.value.trim();
      const phoneNumber = document.getElementById('phoneNumber')?.value.trim();
      const course = document.getElementById('course')?.value;
      const yearLevel = document.getElementById('yearLevel')?.value;
      const password = document.getElementById('password')?.value;
      const confirmPassword = document.getElementById('confirmPassword')?.value;
      const agreeTerms = document.getElementById('agreeTerms')?.checked;

      if (!name || !studentId || !email || !phoneNumber || !course || !yearLevel || !password || !confirmPassword) {
        e.preventDefault();
        alertSystem.show('warning', 'Complete all details', 'Please fill in all required fields.');
        return;
      }
      if (!/.+@.+\..+/.test(email)) {
        e.preventDefault();
        alertSystem.show('warning', 'Invalid email', 'Please enter a valid email address.');
        return;
      }
      if (password !== confirmPassword) {
        e.preventDefault();
        alertSystem.show('warning', 'Passwords do not match', 'Please re-enter your password.');
        return;
      }
      if (!agreeTerms) {
        e.preventDefault();
        alertSystem.show('warning', 'Terms not accepted', 'Please agree to the Terms and Conditions.');
        return;
      }
      // allow normal form submission to PHP
    });
  }
});

// Success Modal Functions
function openSuccessModal() {
  const modal = document.getElementById('successModal');
  modal.style.display = 'block';
  document.body.style.overflow = 'hidden';
}

function closeSuccessModal() {
  const modal = document.getElementById('successModal');
  modal.style.display = 'none';
  document.body.style.overflow = 'auto';
}

function openAccountSuccessModal() {
  const modal = document.getElementById('accountSuccessModal');
  modal.style.display = 'block';
  document.body.style.overflow = 'hidden';
}

function closeAccountSuccessModal() {
  const modal = document.getElementById('accountSuccessModal');
  modal.style.display = 'none';
  document.body.style.overflow = 'auto';
}

function redirectToLogin() {
  closeAccountSuccessModal();
  window.location.href = 'student-login.html';
}
