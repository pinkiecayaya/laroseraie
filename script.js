// Shopping Cart Functionality

// Initialize cart from localStorage
let cart = JSON.parse(localStorage.getItem('cart')) || [];

// Add item to cart
function addToCart(name, price, image) {
    // Check if item already exists in cart
    const existingItem = cart.find(item => item.name === name);
    
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({
            name: name,
            price: price,
            image: image,
            quantity: 1
        });
    }
    
    // Save to localStorage
    localStorage.setItem('cart', JSON.stringify(cart));
    
    // Update cart count
    updateCartCount();
    
    // Show feedback
    alert(name + ' added to cart!');
}

// Update cart count display
function updateCartCount() {
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    const cartCountElement = document.getElementById('cart-count');
    if (cartCountElement) {
        cartCountElement.textContent = totalItems;
    }
}

// Navigate to cart page
function goToCart() {
    window.location.href = 'cart.html';
}

// Navigate to checkout page
function goToCheckout() {
    if (cart.length === 0) {
        alert('Your cart is empty!');
        return;
    }
    window.location.href = 'checkout.html';
}

// Display cart items on cart page
function displayCart() {
    const cartItemsContainer = document.getElementById('cart-items');
    const emptyCart = document.getElementById('empty-cart');
    const totalItemsElement = document.getElementById('total-items');
    
    if (!cartItemsContainer) return;
    
    cartItemsContainer.innerHTML = '';
    
    if (cart.length === 0) {
        emptyCart.style.display = 'block';
        totalItemsElement.textContent = '0';
        return;
    }
    
    emptyCart.style.display = 'none';
    
    cart.forEach((item, index) => {
        const cartItemDiv = document.createElement('div');
        cartItemDiv.className = 'cart-item';
        cartItemDiv.innerHTML = `
            <div class="cart-item-frame">
                <img src="${item.image}" alt="${item.name}" class="cart-item-image">
            </div>
            <div class="cart-item-details">
                <h3 class="cart-item-name">${item.name}</h3>
                <p class="cart-item-price">RP ${formatPrice(item.price)}</p>
            </div>
            <div class="quantity-controls">
                <button class="qty-btn" onclick="decreaseQuantity(${index})">−</button>
                <span class="quantity">${item.quantity}</span>
                <button class="qty-btn" onclick="increaseQuantity(${index})">+</button>
            </div>
            <button class="remove-btn" onclick="removeItem(${index})">✕</button>
        `;
        cartItemsContainer.appendChild(cartItemDiv);
    });
    
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    totalItemsElement.textContent = totalItems;
}

// Display checkout items
function displayCheckout() {
    const checkoutItemsContainer = document.getElementById('checkout-items');
    const checkoutTotalElement = document.getElementById('checkout-total');
    
    if (!checkoutItemsContainer) return;
    
    checkoutItemsContainer.innerHTML = '';
    
    if (cart.length === 0) {
        window.location.href = 'cart.html';
        return;
    }
    
    cart.forEach((item) => {
        const checkoutItemDiv = document.createElement('div');
        checkoutItemDiv.className = 'checkout-item';
        checkoutItemDiv.innerHTML = `
            <div class="checkout-item-left">
                <div class="checkout-item-frame">
                    <img src="${item.image}" alt="${item.name}" class="checkout-item-image">
                </div>
                <div class="checkout-item-name">${item.name}</div>
            </div>
            <div class="checkout-item-right">
                <div class="checkout-item-price">RP ${formatPrice(item.price)}</div>
                <div class="checkout-item-qty">x${item.quantity}</div>
            </div>
        `;
        checkoutItemsContainer.appendChild(checkoutItemDiv);
    });
    
    const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
    checkoutTotalElement.textContent = totalItems;
}

// Increase quantity
function increaseQuantity(index) {
    cart[index].quantity += 1;
    localStorage.setItem('cart', JSON.stringify(cart));
    displayCart();
}

// Decrease quantity
function decreaseQuantity(index) {
    if (cart[index].quantity > 1) {
        cart[index].quantity -= 1;
        localStorage.setItem('cart', JSON.stringify(cart));
        displayCart();
    } else {
        removeItem(index);
    }
}

// Remove item from cart
function removeItem(index) {
    if (confirm('Remove this item from cart?')) {
        cart.splice(index, 1);
        localStorage.setItem('cart', JSON.stringify(cart));
        displayCart();
        
        // Redirect to homepage if cart is empty
        if (cart.length === 0) {
            setTimeout(() => {
                window.location.href = 'index.html';
            }, 500);
        }
    }
}

// Confirm order
function confirmOrder() {
    // Get form values
    const name = document.getElementById('customer-name').value.trim();
    const phone = document.getElementById('customer-phone').value.trim();
    const email = document.getElementById('customer-email').value.trim();
    const address = document.getElementById('address').value.trim();
    const notes = document.getElementById('notes').value.trim();
    
    // Get selected payment method
    const paymentMethod = document.querySelector('input[name="payment"]:checked');
    
    // Validate required fields
    if (!name) {
        alert('Please enter your name!');
        document.getElementById('customer-name').focus();
        return;
    }
    
    if (!phone) {
        alert('Please enter your phone number!');
        document.getElementById('customer-phone').focus();
        return;
    }
    
    if (!address) {
        alert('Please enter your delivery address!');
        document.getElementById('address').focus();
        return;
    }
    
    if (!paymentMethod) {
        alert('Please select a payment method!');
        return;
    }
    
    if (cart.length === 0) {
        alert('Your cart is empty!');
        return;
    }
    
    // Get payment method label
    let paymentLabel = 'Cash on Delivery';
    if (paymentMethod.value === 'gopay') {
        paymentLabel = 'GoPay (085882175090)';
    } else if (paymentMethod.value === 'bca') {
        paymentLabel = 'BCA Transfer (7651967191)';
    }
    
    // Prepare order data
    const orderData = {
        cart: cart,
        name: name,
        phone: phone,
        email: email,
        address: address,
        notes: notes,
        payment_method: paymentLabel
    };
    
    // Show loading state
    const checkoutBtn = document.querySelector('.checkout-btn');
    const originalText = checkoutBtn.innerHTML;
    checkoutBtn.innerHTML = 'Processing...';
    checkoutBtn.disabled = true;
    
    // Send order to server
    fetch('process_order.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify(orderData)
    })
    .then(response => response.json())
    .then(data => {
        if (data.success) {
            // Store order info for confirmation page
            localStorage.setItem('lastOrderNumber', data.order_number);
            localStorage.setItem('lastPaymentMethod', paymentLabel);
            localStorage.setItem('lastOrderData', JSON.stringify(orderData)); // Save complete order data
            
            // Clear cart
            localStorage.removeItem('cart');
            cart = [];
            
            // Redirect to confirmation page
            window.location.href = 'confirmation.html';
        } else {
            // Show error message
            alert('Error: ' + data.message);
            checkoutBtn.innerHTML = originalText;
            checkoutBtn.disabled = false;
        }
    })
    .catch(error => {
        console.error('Error:', error);
        alert('Failed to process order. Please try again.');
        checkoutBtn.innerHTML = originalText;
        checkoutBtn.disabled = false;
    });
}

// Format price with thousands separator
function formatPrice(price) {
    return price.toString().replace(/\B(?=(\d{3})+(?!\d))/g, ".");
}

// Initialize cart count on page load
document.addEventListener('DOMContentLoaded', function() {
    updateCartCount();
});

// Show flower detail modal
function showFlowerDetail(name, image, price, shortDesc, longDesc) {
    const modal = document.getElementById('flowerModal');
    const modalImage = document.getElementById('modalImage');
    const modalTitle = document.getElementById('modalTitle');
    const modalPrice = document.getElementById('modalPrice');
    const modalShortDesc = document.getElementById('modalShortDesc');
    const modalLongDesc = document.getElementById('modalLongDesc');
    const modalAddBtn = document.getElementById('modalAddBtn');
    
    // Set modal content
    modalImage.src = image;
    modalImage.alt = name;
    modalTitle.textContent = name;
    modalPrice.textContent = 'RP ' + formatPrice(price);
    modalShortDesc.textContent = shortDesc;
    modalLongDesc.textContent = longDesc;
    
    // Set add to cart button onclick
    modalAddBtn.onclick = function() {
        addToCart(name, price, image);
        closeFlowerDetail();
    };
    
    // Show modal
    modal.style.display = 'block';
    document.body.style.overflow = 'hidden'; // Prevent background scrolling
}

// Close flower detail modal
function closeFlowerDetail() {
    const modal = document.getElementById('flowerModal');
    modal.style.display = 'none';
    document.body.style.overflow = 'auto'; // Restore scrolling
}

// Close modal when clicking outside
window.onclick = function(event) {
    const modal = document.getElementById('flowerModal');
    if (event.target === modal) {
        closeFlowerDetail();
    }
}

// Close modal with Escape key
document.addEventListener('keydown', function(event) {
    if (event.key === 'Escape') {
        closeFlowerDetail();
    }
});