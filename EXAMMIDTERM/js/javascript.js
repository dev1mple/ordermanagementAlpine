// CORE / jQuery-style implementation (original)
// --------------------------------------------------
let order = {};
let total = 0;

function addItem(name, price) {
    const qtyInput = document.getElementById(`qty-${name}`);
    let quantity = parseInt(qtyInput.value);
    if (isNaN(quantity) || quantity <= 0) {
        alert("Please enter a valid quantity.");
        return;
    }

    if (order[name]) {
        order[name].quantity += quantity;
    } else {
        order[name] = { price: price, quantity: quantity };
    }

    updateOrder();
}

function updateOrder() {
    const orderList = document.getElementById('order-list');
    const totalDisplay = document.getElementById('total');
    orderList.innerHTML = '';
    total = 0;

    for (let item in order) {
        const { price, quantity } = order[item];
        total += price * quantity;

        const itemDiv = document.createElement('div');
        itemDiv.classList.add('ordered-item');
        itemDiv.innerText = `${item} - Qty: ${quantity}`;
        orderList.appendChild(itemDiv);
    }

    totalDisplay.innerText = `₱${total}`;
}

function payOrder() {
    const cashInput = document.getElementById('cash');
    let cash = parseFloat(cashInput.value);
    if (isNaN(cash) || cash < total) {
        alert("Not enough balance. Please try again.");
        return;
    }

    let change = cash - total;
    alert(`Payment successful!\nChange: ₱${change.toFixed(2)}`);

    // Reset
    order = {};
    total = 0;
    document.getElementById('order-list').innerHTML = '';
    document.getElementById('total').innerText = '₱0';
    document.getElementById('cash').value = '';
    document.querySelectorAll(".qty-input").forEach(input => input.value = '');
}

// --------------------------------------------------
// ALPINE.JS VERSION (equivalent to the CORE code above)
// NOTE: Comments below mark where we change Core/DOM code to Alpine.
// --------------------------------------------------

// Changed to Alpine.js: this function is now used in x-data="orderApp()"
function orderApp() {
    return {
        // Changed to Alpine.js: state is now inside the Alpine component,
        // instead of using global variables `order` and `total`.
        order: {},
        total: 0,
        cash: null,

        // Changed to Alpine.js: we pass quantity directly from the template
        // instead of reading with document.getElementById.
        addItem(name, price, quantity) {
            if (!quantity || quantity <= 0) {
                alert("Please enter a valid quantity.");
                return;
            }

            if (this.order[name]) {
                this.order[name].quantity += quantity;
            } else {
                this.order[name] = { price: price, quantity: quantity };
            }

            this.updateOrder();
        },

        // Changed to Alpine.js: no direct DOM manipulation (no innerHTML);
        // the template will loop over `order` using x-for and bind `total` with x-text.
        updateOrder() {
            this.total = Object.values(this.order).reduce(
                (sum, item) => sum + item.price * item.quantity,
                0
            );
        },

        // Changed to Alpine.js: `cash` comes from x-model, and we reset
        // only the Alpine state; the template handles the UI.
        payOrder() {
            if (!this.cash || this.cash < this.total) {
                alert("Not enough balance. Please try again.");
                return;
            }

            const change = this.cash - this.total;
            alert(`Payment successful!\nChange: ₱${change.toFixed(2)}`);

            this.reset();
        },

        // Changed to Alpine.js: clear state inside the component
        // instead of querying and clearing DOM elements manually.
        reset() {
            this.order = {};
            this.total = 0;
            this.cash = null;
        }
    };
}
