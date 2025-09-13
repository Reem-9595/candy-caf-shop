// === Helper Shortcuts ===
const $  = s => document.querySelector(s);
const $$ = s => Array.from(document.querySelectorAll(s));

const state = {
  products: [],
  cart: JSON.parse(localStorage.getItem('candy_cart') || '[]')
};

// Escape HTML (safety)
function escapeHtml(s){
  return (s||'').replace(/[&<>"']/g, m=>( {
    '&':'&amp;', '<':'&lt;', '>':'&gt;', '"':'&quot;', "'":'&#39;'
  }[m]));
}

// === CART CORE ===
function saveCart(){
  localStorage.setItem('candy_cart', JSON.stringify(state.cart));
  updateCartBadge();
  renderCart();
  recalcTotals();
}
function updateCartBadge(){
  $('#cartQty').textContent = state.cart.reduce((a,b)=>a+b.qty,0);
}

// === PRODUCTS ===
async function fetchProducts(){
  try{
    const res = await fetch("api/products.php");
    const data = await res.json();
    state.products = data.products || [];
    renderProducts();
  } catch(e){
    console.error("Fetch products failed", e);
  }
}
function renderProducts(){
  const grid = $('#productGrid');
  grid.innerHTML='';
  state.products.forEach(p=>{
    const card=document.createElement('div');
    card.className='card';
    const img=p.image||'img/products/placeholder.svg';
    card.innerHTML=`
      <img src="${img}" alt="${escapeHtml(p.name)}" onerror="this.src='img/products/placeholder.svg'">
      <h3>${escapeHtml(p.name)}</h3>
      <p class="muted">${escapeHtml(p.description||'')}</p>
      <div class="price">AED ${Number(p.price).toFixed(2)}</div>
      <div class="actions">
        <button class="btn btn--primary" data-add="${p.id}">Add to Cart</button>
      </div>`;
    grid.appendChild(card);
  });
  // حدث واحد على grid لكل أزرار Add to Cart
  grid.onclick=e=>{
    const id=e.target.getAttribute('data-add');
    if(id){
      const product = state.products.find(x=>String(x.id)===String(id));
      addToCart(product);
    }
  };
}

// === CART ===
function addToCart(p){
  if(!p) return;
  const ex=state.cart.find(x=>x.id==p.id);
  if(ex) ex.qty++;
  else state.cart.push({id:p.id,name:p.name,price:+p.price,image:p.image,qty:1});
  saveCart();
  openCart();
}
function renderCart(){
  const box=$('#cartItems');
  box.innerHTML='';
  if(!state.cart.length){
    box.innerHTML='<p class="muted">Your cart is empty.</p>';
    return;
  }
  state.cart.forEach(item=>{
    const row=document.createElement('div');
    row.className='cart-row';
    row.innerHTML=`
      <img src="${item.image||'img/products/placeholder.svg'}">
      <div><strong>${escapeHtml(item.name)}</strong><div class="muted">AED ${item.price}</div></div>
      <div class="qty">
        <button data-dec="${item.id}">-</button>
        <span>${item.qty}</span>
        <button data-inc="${item.id}">+</button>
        <button data-del="${item.id}">🗑</button>
      </div>`;
    box.appendChild(row);
  });
  box.onclick=e=>{
    const id=+(e.target.dataset.inc||e.target.dataset.dec||e.target.dataset.del||0);
    if(!id) return;
    const it=state.cart.find(i=>i.id==id);
    if(!it) return;
    if(e.target.dataset.inc) it.qty++;
    if(e.target.dataset.dec) it.qty=Math.max(1,it.qty-1);
    if(e.target.dataset.del) state.cart=state.cart.filter(i=>i.id!=id);
    saveCart();
  };
}
function recalcTotals(){
  const subtotal=state.cart.reduce((a,b)=>a+b.qty*b.price,0);
  const delivery=subtotal>=80?0:12;
  $('#tSubtotal').textContent=`AED ${subtotal.toFixed(2)}`;
  $('#tDelivery').textContent=`AED ${delivery.toFixed(2)}`;
  $('#tTotal').textContent=`AED ${(subtotal+delivery).toFixed(2)}`;
}

// === CART UI ===
function openCart(){ $('#cartDrawer').classList.add('open'); }
function closeCart(){ $('#cartDrawer').classList.remove('open'); }

// === CHECKOUT ===
$('#checkoutForm').onsubmit=async e=>{
  e.preventDefault();
  if(!state.cart.length) return alert("Cart empty");
  const fd=new FormData(e.target);
  const payload={
    customer:{
      full_name:fd.get('full_name'),
      email:fd.get('email'),
      phone:fd.get('phone')
    },
    delivery_method:fd.get('delivery_method'),
    address:{line:fd.get('address_line'),city:fd.get('city')},
    payment_method:fd.get('payment_method'),
    notes:fd.get('notes'),
    items:state.cart.map(i=>({product_id:i.id,qty:i.qty}))
  };
  try{
    const res=await fetch("api/create-order.php",{
      method:"POST",headers:{'Content-Type':'application/json'},
      body:JSON.stringify(payload)
    });
    const data=await res.json();
    if(data.redirect_url){ location.href=data.redirect_url; }
    else {
      alert("Order placed (COD)!");
      state.cart=[];
      saveCart();
      closeCart();
    }
  }catch(err){
    alert("Checkout error: "+err.message);
  }
};

// === EVENTS ===
$('#cartBtn').onclick=openCart;
$('#closeCart').onclick=closeCart;

// === INIT ===
window.onload=()=>{
  fetchProducts();
  updateCartBadge();
  renderCart();
  recalcTotals();
};
