// ══════════════════════════════════════════
//  UBuddy — main.js
//  Shared JS for Home Page & global utils
// ══════════════════════════════════════════

/* ── SAMPLE PRODUCT DATA (replace later with PHP/MySQL fetch) ── */
const PRODUCTS = [
  { id:1, name:'Calculus Textbook (KM1)', category:'books',     price:25, condition:'Good',  emoji:'📚', seller:'Ahmad R.',  soldCount:3 },
  { id:2, name:'USB-C Hub 7-in-1',        category:'gadgets',   price:40, condition:'Like New', emoji:'💻', seller:'Farah H.',  soldCount:1 },
  { id:3, name:'Laptop Backpack 15"',      category:'others',    price:18, condition:'Fair',  emoji:'🎒', seller:'Noor A.',   soldCount:5 },
  { id:4, name:'Ergonomic Study Chair',    category:'furniture', price:60, condition:'Good',  emoji:'🪑', seller:'Rifqi A.',  soldCount:2 },
  { id:5, name:'Physics Lab Manual',       category:'books',     price:10, condition:'Fair',  emoji:'📖', seller:'Ahmad R.',  soldCount:7 },
  { id:6, name:'Scientific Calculator',   category:'gadgets',   price:35, condition:'Good',  emoji:'🔢', seller:'Farah H.',  soldCount:4 },
  { id:7, name:'Mini Desk Lamp',           category:'furniture', price:15, condition:'Good',  emoji:'💡', seller:'Noor A.',   soldCount:6 },
  { id:8, name:'Lab Coat (Size M)',        category:'others',    price:12, condition:'Like New', emoji:'🥼', seller:'Rifqi A.',  soldCount:3 },
];

/* ── CART (localStorage) ── */
function getCart() {
  return JSON.parse(localStorage.getItem('ubuddy_cart') || '[]');
}
function saveCart(cart) {
  localStorage.setItem('ubuddy_cart', JSON.stringify(cart));
  updateCartBadge();
}
function addToCart(productId) {
  const cart = getCart();
  const existing = cart.find(i => i.id === productId);
  if (existing) {
    existing.qty++;
  } else {
    const product = PRODUCTS.find(p => p.id === productId);
    if (product) cart.push({ ...product, qty: 1 });
  }
  saveCart(cart);
  showToast('✅ Item added to cart!');
}
function updateCartBadge() {
  const cart = getCart();
  const total = cart.reduce((s, i) => s + i.qty, 0);
  const badge = document.getElementById('cart-count');
  if (badge) {
    badge.textContent = total;
    badge.style.display = total > 0 ? 'flex' : 'none';
  }
}

/* ── TOAST ── */
function showToast(msg) {
  const t = document.getElementById('toast');
  if (!t) return;
  t.textContent = msg;
  t.classList.add('show');
  setTimeout(() => t.classList.remove('show'), 3000);
}

/* ── NAVBAR scroll shadow ── */
window.addEventListener('scroll', () => {
  const nav = document.getElementById('navbar');
  if (nav) nav.classList.toggle('scrolled', window.scrollY > 20);
});

/* ── MOBILE MENU ── */
function toggleMenu() {
  const m = document.getElementById('mobileMenu');
  if (m) m.classList.toggle('open');
}

/* ── ANIMATED COUNTERS (hero stats) ── */
function animateCounter(el, target, suffix = '') {
  if (!el) return;
  let start = 0;
  const duration = 1800;
  const step = target / (duration / 16);
  const timer = setInterval(() => {
    start += step;
    if (start >= target) { start = target; clearInterval(timer); }
    el.textContent = Math.floor(start).toLocaleString() + suffix;
  }, 16);
}

/* ── PRODUCT CARD HTML ── */
function createProductCard(p) {
  const condClass = p.condition === 'Good' || p.condition === 'Like New' ? 'cond-good' : 'cond-fair';
  return `
    <div class="product-card" data-cat="${p.category}" onclick="window.location='product_detail.html?id=${p.id}'">
      <div class="product-img">
        <span>${p.emoji}</span>
        <span class="product-condition ${condClass}">${p.condition}</span>
      </div>
      <div class="product-body">
        <div class="product-name">${p.name}</div>
        <div class="product-seller">👤 ${p.seller}</div>
        <div class="product-footer">
          <div class="product-price">RM ${p.price} <span>/unit</span></div>
          <button class="btn-cart btn" onclick="event.stopPropagation(); addToCart(${p.id})" title="Add to cart">🛒</button>
        </div>
      </div>
    </div>`;
}

/* ── FILTER PRODUCTS ── */
function filterItems(cat, btn) {
  document.querySelectorAll('.filter-tab').forEach(b => b.classList.remove('active'));
  if (btn) btn.classList.add('active');

  const grid = document.getElementById('listingsGrid');
  if (!grid) return;

  const filtered = cat === 'all' ? PRODUCTS : PRODUCTS.filter(p => p.category === cat);
  grid.innerHTML = filtered.map(createProductCard).join('');
}

/* ── INIT HOME PAGE ── */
function initHome() {
  const grid = document.getElementById('listingsGrid');
  if (!grid) return;

  // Render all cards
  filterItems('all', null);

  // Counters
  setTimeout(() => {
    animateCounter(document.getElementById('stat-items'), 248);
    animateCounter(document.getElementById('stat-users'), 512);
    animateCounter(document.getElementById('stat-co2'), 134);
  }, 400);
}

/* ── NAVBAR AUTH STATE ── */
function updateNavbar() {
  const user = JSON.parse(localStorage.getItem('ubuddy_user') || 'null');
  const navActions = document.querySelector('.nav-actions');
  if (!navActions) return;

  if (user) {
    navActions.innerHTML = `
      <a href="profile.html" class="btn btn-outline">👤 ${user.name.split(' ')[0]}</a>
      <button class="btn btn-primary" onclick="logoutUser()">Logout</button>
      <a href="cart.html" class="btn btn-icon btn-outline" title="Cart" style="position:relative">
        🛒
        <span id="cart-count" style="
          position:absolute; top:-6px; right:-6px;
          background:var(--green-500); color:#fff;
          width:18px; height:18px; border-radius:50%;
          font-size:.65rem; font-weight:700;
          display:none; align-items:center; justify-content:center;
        ">0</span>
      </a>
    `;
  }
}

function logoutUser() {
  localStorage.removeItem('ubuddy_user');
  localStorage.removeItem('ubuddy_cart');
  fetch('php/logout.php').finally(() => {
    window.location.href = '/ubuddy/index.html';
  });
}

/* ── RUN ON LOAD ── */
document.addEventListener('DOMContentLoaded', () => {
  updateNavbar();
  updateCartBadge();
  initHome();
});