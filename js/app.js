// ============================================================================
// General Functions (jQuery)
// ============================================================================

$(() => {
    $('form :input:not(button):first').focus();
    $('.err:first').prev().focus();
    $('.err:first').prev().find(':input:first').focus();

    $(document).on('click', '[data-confirm]', e => {
        const text = e.target.dataset.confirm || 'Are you sure?';
        if (!confirm(text)) {
            e.preventDefault();
            e.stopImmediatePropagation();
        }
    });

    $(document).on('click', '[data-get]', e => {
        e.preventDefault();
        const url = e.target.dataset.get;
        location = url || location;
    });

    $(document).on('click', '[data-post]', e => {
        e.preventDefault();
        const url = e.target.dataset.post;
        const f = $('<form>').appendTo(document.body)[0];
        f.method = 'POST';
        f.action = url || location;
        f.submit();
    });

    $('[type=reset]').on('click', e => {
        e.preventDefault();
        location = location;
    });

    $('[data-upper]').on('input', e => {
        const a = e.target.selectionStart;
        const b = e.target.selectionEnd;
        e.target.value = e.target.value.toUpperCase();
        e.target.setSelectionRange(a, b);
    });

    $('label.upload input[type=file]').on('change', e => {
        const f = e.target.files[0];
        const img = $(e.target).siblings('img')[0];
        if (!img) return;

        img.dataset.src ??= img.src;

        if (f?.type.startsWith('image/')) {
            img.src = URL.createObjectURL(f);
        } else {
            img.src = img.dataset.src;
            e.target.value = '';
        }
    });

    $('.password-toggle-btn').on('click', function(e) {
        e.preventDefault();
        const fieldId = $(this).closest('.password-field-wrapper').data('field-id');
        const input = document.getElementById(fieldId);
        const icon = $(this).find('i');
        
        if (input.type === 'password') {
            input.type = 'text';
            icon.removeClass('fa-eye').addClass('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.removeClass('fa-eye-slash').addClass('fa-eye');
        }
    });

    $('.password-field').on('focus change input', function() {
        const wrapper = $(this).closest('.password-field-wrapper');
        const btn = wrapper.find('.password-toggle-btn');
        if (this.value.length > 0) {
            btn.addClass('visible');
        } else {
            btn.removeClass('visible');
        }
    });
});

// ============================================================================
// Shopping Cart (localStorage + session sync)
// ============================================================================

let iconCart = document.querySelector('.icon-cart');
let closeCart = document.querySelector('.close');
let body = document.querySelector('body');
let listProductHTML = document.querySelector('.listProduct');
let listCartHTML = document.querySelector('.listCart');
let iconCartSpan = document.querySelector('.icon-cart span');

let carts = [];

iconCart?.addEventListener('click', () => {
    body.classList.toggle('showCart');
});
closeCart?.addEventListener('click', () => {
    body.classList.toggle('showCart');
});

const addToCart = (item_id, item_name, item_price, item_image, qty = 1) => {
    try {
        let index = carts.findIndex(item => item.item_id === item_id);
        if (index >= 0) {
            carts[index].quantity += qty;
        } else {
            carts.push({
                item_id,
                name: item_name,
                price: parseFloat(item_price),
                image: item_image,
                quantity: qty
            });
        }
        saveCart();
        updateCartDisplay();
    } catch (error) {
        console.error('Error adding item to cart:', error);
    }
};

const saveCart = () => {
    try {
        localStorage.setItem('cart', JSON.stringify(carts));
    } catch (error) {
        console.error('Error saving cart:', error);
        alert('Failed to save cart. Please try again.');
    }
};

const loadCart = () => {
    try {
        const storedCart = localStorage.getItem('cart');
        if (storedCart) {
            carts = JSON.parse(storedCart);
        }
    } catch (error) {
        console.error('Error loading cart:', error);
        carts = [];
    }
};

const updateCartDisplay = () => {
    try {
        fetch('/api/get_cart_count.php')
            .then(response => response.json())
            .then(data => {
                const totalQuantity = data.total || 0;
                const cartBadge = document.getElementById('cart-badge');
                if (cartBadge) {
                    if (totalQuantity > 0) {
                        cartBadge.textContent = totalQuantity;
                        cartBadge.style.display = 'inline-flex';
                    } else {
                        cartBadge.style.display = 'none';
                    }
                }
            })
            .catch(error => console.error('Error fetching cart count:', error));

        if (listCartHTML) {
            listCartHTML.innerHTML = '';
            carts.forEach(cart => {
                let newCart = document.createElement('div');
                newCart.classList.add('item');
                newCart.dataset.id = cart.item_id;
                newCart.innerHTML = `
                    <div class="image"><img src="${cart.image}" alt="${cart.name}"></div>
                    <div class="name">${cart.name}</div>
                    <div class="totalPrice">RM ${(cart.price * cart.quantity).toFixed(2)}</div>
                    <div class="quantity">
                        <span class="minus"><</span>
                        <span>${cart.quantity}</span>
                        <span class="plus">></span>
                    </div>
                `;
                listCartHTML.appendChild(newCart);
            });
        }

        if (iconCartSpan) {
            let totalQuantity = 0;
            carts.forEach(cart => {
                totalQuantity += cart.quantity;
            });
            iconCartSpan.textContent = totalQuantity;
        }
    } catch (error) {
        console.error('Error updating cart display:', error);
    }
};

const updateCartAPI = (productId, quantity) => {
    console.log('Updating cart:', productId, quantity);
    fetch('/api/add_to_cart.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `product_id=${productId}&quantity=${quantity}`
    })
    .then(response => {
        console.log('Response status:', response.status);
        return response.json();
    })
    .then(data => {
        console.log('API Response:', data);
        if (data.success) {
            updateCartDisplay();
        }
    })
    .catch(error => {
        console.error('Error updating cart:', error);
    });
};

document.addEventListener('change', (e) => {
    if (e.target.name === 'quantity' && e.target.closest('.table')) {
        const form = e.target.closest('form');
        if (!form) return;
        form.submit();
    }
});

document.addEventListener('submit', (e) => {
    if (e.target.classList.contains('add-to-cart-form')) {
        e.preventDefault();
        
        const form = e.target;
        const productId = form.querySelector('input[name="id"]').value;
        const unit = parseInt(form.querySelector('select[name="unit"]').value) || 0;
        
        if (unit > 0) {
            updateCartAPI(productId, unit);
            form.querySelector('select[name="unit"]').value = '0';
        }
    }
});

listProductHTML?.addEventListener('click', (e) => {
    if (e.target.classList.contains('addCart')) {
        const item = e.target.closest('.item');
        if (!item) return;

        const item_id = item.getAttribute('data-id');
        const item_name = item.getAttribute('data-name');
        const item_price = item.getAttribute('data-price');
        const item_image = item.getAttribute('data-image');

        if (!item_id || !item_name || !item_price || !item_image) {
            console.error("Missing product data:", { item_id, item_name, item_price, item_image });
            alert('Product information is incomplete. Please try again.');
            return;
        }

        addToCart(item_id, item_name, item_price, item_image);
    }
});

listCartHTML?.addEventListener('click', (e) => {
    if (e.target.classList.contains('plus') || e.target.classList.contains('minus')) {
        let item = e.target.closest('.item');
        let item_id = item.dataset.id;
        let index = carts.findIndex(c => c.item_id === item_id);

        if (index >= 0) {
            if (e.target.classList.contains('plus')) {
                carts[index].quantity += 1;
            } else {
                carts[index].quantity -= 1;
                if (carts[index].quantity <= 0) {
                    carts.splice(index, 1);
                }
            }
            saveCart();
            updateCartDisplay();
        }
    }
});

// ============================================================================
// Checkout Payment Form Handling (localStorage -> PHP)
// ============================================================================

document.getElementById('goToPayment')?.addEventListener('submit', function (e) {
    e.preventDefault();
    try {
        const cart = localStorage.getItem('cart');
        if (!cart) {
            alert('Your cart is empty.');
            return;
        }
        document.getElementById('cartData').value = cart;
        this.submit();
    } catch (error) {
        console.error('Error submitting checkout:', error);
        alert('Failed to proceed checkout.');
    }
});

// ============================================================================
// Init App
// ============================================================================

const initApp = () => {
    loadCart();
    updateCartDisplay();
};
initApp();
