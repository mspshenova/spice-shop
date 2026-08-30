
let cart = JSON.parse(localStorage.getItem('cart')) || [];

document.addEventListener('DOMContentLoaded', () => {
    updateCartUI();

    if (window.location.hash === '#tab-wishlist') {
        const wishlistBtn = document.querySelector('button[onclick*="tab-wishlist"]');
        if (wishlistBtn) {
            switchTab('tab-wishlist', wishlistBtn);
        }
    }
});


function addToCart(title, price) {
    const existingItem = cart.find(item => item.title === title);
    if (existingItem) {
        existingItem.quantity += 1;
    } else {
        cart.push({ title, price, quantity: 1 });
    }
    saveCart();
}


function saveCart() {
    localStorage.setItem('cart', JSON.stringify(cart));
    updateCartUI();
}

function updateCartUI() {
    const totalCount = cart.reduce((sum, item) => sum + item.quantity, 0);
    const headerCart = document.getElementById('header-cart-count');
    const floatCart = document.getElementById('floating-cart-count');
    
    if (headerCart) headerCart.innerText = totalCount;
    if (floatCart) floatCart.innerText = totalCount;
}


function openCartModal() {
    renderCart();
    showModal('modal-overlay');
}


function renderCart() {
    const modalBody = document.getElementById('modal-body');
    if (!modalBody) return;

    if (cart.length === 0) {
        modalBody.innerHTML = `
            <h2 class="modal-title">Ваша корзина</h2>
            <p style="text-align: center; margin: 30px 0; color: #777;">Корзина пока пуста</p>
        `;
        return;
    }

    let productsSum = 0;
    const itemsHTML = cart.map((item, index) => {
        const itemTotal = item.price * item.quantity;
        productsSum += itemTotal;
        return `
            <div class="cart-item">
                <div class="cart-item-info">
                    <strong>${item.title}</strong>
                    <div class="cart-item-price">${item.price} ₽ × ${item.quantity} = ${itemTotal} ₽</div>
                </div>
                <div class="cart-item-controls">
                    <button type="button" onclick="changeQuantity(${index}, -1)">-</button>
                    <span>${item.quantity}</span>
                    <button type="button" onclick="changeQuantity(${index}, 1)">+</button>
                    <button type="button" class="remove-btn" onclick="removeItem(${index})">🗑️</button>
                </div>
            </div>
        `;
    }).join('');

    const deliveryOptions = `
        <div class="cart-delivery-options">
            <h4>Выберите способ доставки:</h4>
            <label><input type="radio" name="deliveryMethod" value="0" checked onchange="updateTotalSum()"> Самовывоз из магазина (0 ₽)</label>
            <label><input type="radio" name="deliveryMethod" value="300" onchange="updateTotalSum()"> Курьерская доставка (300 ₽)</label>
            <label><input type="radio" name="deliveryMethod" value="350" onchange="updateTotalSum()"> СДЭК (350 ₽)</label>
            <label><input type="radio" name="deliveryMethod" value="400" onchange="updateTotalSum()"> Почта России (400 ₽)</label>
        </div>
    `;

    modalBody.innerHTML = `
        <h2 class="modal-title">Ваша корзина</h2>
        <div class="cart-items-list">${itemsHTML}</div>
        ${deliveryOptions}
        <div class="cart-summary">
            <span>Итого:</span>
            <strong id="cart-total-sum">${productsSum} ₽</strong>
        </div>
        <button class="btn" style="width: 100%; margin-top: 20px;" onclick="placeOrder()">Оформить заказ</button>
    `;
    
    window.productsSumForTotal = productsSum; 
    updateTotalSum();
}


window.updateTotalSum = function() {
    const deliveryMethod = document.querySelector('input[name="deliveryMethod"]:checked');
    const deliveryCost = deliveryMethod ? parseInt(deliveryMethod.value, 10) : 0;
    const finalSum = (window.productsSumForTotal || 0) + deliveryCost;
    
    const totalEl = document.getElementById('cart-total-sum');
    if (totalEl) totalEl.innerText = `${finalSum} ₽`;
};

function changeQuantity(index, delta) {
    if (!cart[index]) return;
    cart[index].quantity += delta;
    if (cart[index].quantity <= 0) cart.splice(index, 1);
    saveCart();
    renderCart();
}

function removeItem(index) {
    if (!cart[index]) return;
    cart.splice(index, 1);
    saveCart();
    renderCart();
}

function placeOrder() {
    alert('Спасибо за заказ! Наш менеджер свяжется с вами в ближайшее время.');
    cart = [];
    saveCart();
    closeModal('modal-overlay');
}


window.showModal = function(id) {
    const modal = document.getElementById(id);
    if (modal) {
        modal.style.display = 'flex';
        setTimeout(() => { modal.classList.add('active'); }, 10);
    }
};

window.closeModal = function(id) {
    const modal = id ? document.getElementById(id) : document.querySelector('.modal-overlay.active');
    if (modal) {
        modal.classList.remove('active');
        setTimeout(() => { modal.style.display = 'none'; }, 300);
    }
};

window.onclick = function(event) {
    if (event.target.classList.contains('modal-overlay')) {
        closeModal(event.target.id);
    }
};


const productsData = {
    'kurkuma': { title: 'Куркума индийская', desc: '100% натуральная молотая куркума премиум-качества. Придает блюдам теплый древесный аромат.', price: 280 },
    'sumah': { title: 'Сумах натуральный', desc: 'Восточная специя с приятной фруктовой кислинкой. Традиционно используется как замена лимону.', price: 310 },
    'rosemary': { title: 'Розмарин (иглы)', desc: 'Отборные сушеные иглы розмарина с ярким хвойно-камфорным ароматом.', price: 250 }
};

window.openQuickView = function(id) {
    const product = productsData[id];
    const modalBody = document.getElementById('modal-body');
    if (modalBody && product) {
        modalBody.innerHTML = `
            <h2 class="modal-title">${product.title}</h2>
            <p class="modal-desc">${product.desc}</p>
            <div class="modal-price">${product.price} ₽</div>
            <button class="btn" style="width: 100%; text-align: center;" onclick="addToCart('${product.title}', ${product.price}); closeModal('modal-overlay');">Добавить в корзину</button>
        `;
        showModal('modal-overlay');
    }
};


const starContainer = document.getElementById('form-star-rating');
const ratingValueInput = document.getElementById('rating-value');

if (starContainer && ratingValueInput) {
    const stars = Array.from(starContainer.children);
    
    stars.forEach(s => s.classList.add('active'));

    stars.forEach((star, index) => {
        star.addEventListener('click', () => {
            const val = index + 1;
            ratingValueInput.value = val;
            stars.forEach((s, i) => {
                if (i < val) {
                    s.classList.add('active');
                    s.style.color = "var(--turmeric-gold)";
                } else {
                    s.classList.remove('active');
                    s.style.color = "#ddd";
                }
            });
        });
        
        star.addEventListener('mouseenter', () => {
            stars.forEach((s, i) => {
                s.style.color = i <= index ? "var(--turmeric-gold)" : "#ddd";
            });
        });
        
        starContainer.addEventListener('mouseleave', () => {
            const val = parseInt(ratingValueInput.value, 10) || 0;
            stars.forEach((s, i) => {
                s.style.color = i < val ? "var(--turmeric-gold)" : "#ddd";
            });
        });
    });
}


const reviewForm = document.getElementById('submit-review-form');
if (reviewForm) {
    reviewForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const modalBody = document.getElementById('modal-body');
        if (modalBody) {
            modalBody.innerHTML = `
                <h2 class="modal-title" style="color: var(--turmeric-gold);">Спасибо за ваш отзыв!</h2>
                <p class="modal-desc" style="text-align: center;">Ваш отзыв будет опубликован после модерации. Вы получите уведомление на почту.</p>
                <div style="background: var(--cream); padding: 20px; border-radius: 12px; text-align: center; margin-top: 20px;">
                    <p style="font-weight: bold; margin-bottom: 10px;">В качестве благодарности дарим вам промокод:</p>
                    <span style="font-size: 24px; color: var(--paprika-red); border: 2px dashed var(--paprika-red); padding: 5px 15px; border-radius: 8px;">REVIEW10</span>
                    <p style="font-size: 13px; color: #666; margin-top: 10px;">Скидка 10% на следующий заказ!</p>
                </div>
            `;
            showModal('modal-overlay');
            reviewForm.reset();
        }
    });
}


window.openCallModal = function() {
    const modalBody = document.getElementById('modal-body');
    if (modalBody) {
        modalBody.innerHTML = `
            <h2 class="modal-title">Заказать звонок</h2>
            <p class="modal-desc" style="text-align: center;">Оставьте свой номер, и мы перезвоним вам в течение 15 минут.</p>
            <form id="call-back-form" style="display: flex; flex-direction: column; gap: 15px; margin-top: 20px;">
                <input type="text" placeholder="Ваше имя" required style="padding: 12px; border: 1px solid #ddd; border-radius: 10px;">
                <input type="tel" placeholder="+7 (___) ___-__-__" required style="padding: 12px; border: 1px solid #ddd; border-radius: 10px;">
                <button type="submit" class="btn">Жду звонка</button>
            </form>
        `;
        showModal('modal-overlay');

        const callBackForm = document.getElementById('call-back-form');
        if (callBackForm) {
            callBackForm.addEventListener('submit', (e) => {
                e.preventDefault();
                modalBody.innerHTML = `
                    <h2 class="modal-title" style="color: var(--turmeric-gold);">Заявка принята!</h2>
                    <p class="modal-desc" style="text-align: center;">Ожидайте звонка, наш менеджер уже набирает ваш номер.</p>
                `;
            });
        }
    }
};


const contactForm = document.getElementById('contact-feedback-form');
if (contactForm) {
    contactForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const modalBody = document.getElementById('modal-body');
        if (modalBody) {
            modalBody.innerHTML = `
                <h2 class="modal-title" style="color: var(--turmeric-gold);">Сообщение отправлено!</h2>
                <p class="modal-desc" style="text-align: center;">Спасибо за обращение. Мы ответим вам на указанный email в течение 24 часов.</p>
            `;
            showModal('modal-overlay');
            contactForm.reset();
        }
    });
}