<?php
// kitchen.php
require_once 'config/database.php';
// Ideally, protect this page with some kitchen session login, but for demo keeping it open
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kitchen Display System</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.5/font/bootstrap-icons.css">
    <link rel="stylesheet" href="assets/css/style.css">
    <style>
        body { background-color: #eef2f3; }
        .kds-column { min-height: 80vh; background: #fff; border-radius: 12px; padding: 15px; box-shadow: var(--card-shadow); }
        .kds-card { background: #fafafa; border-radius: 8px; padding: 15px; margin-bottom: 15px; box-shadow: 0 2px 4px rgba(0,0,0,0.05); }
    </style>
</head>
<body>

<nav class="navbar navbar-dark bg-dark">
    <div class="container-fluid">
        <a class="navbar-brand fw-bold text-white"><i class="bi bi-display"></i> KDS - Kitchen Display System</a>
        <div>
            <button id="enableAudioBtn" class="btn btn-outline-light btn-sm"><i class="bi bi-volume-mute"></i> Enable Sound</button>
            <span class="text-white ms-3" id="clock"></span>
        </div>
    </div>
</nav>

<div class="container-fluid mt-4">
    <div class="row g-4">
        <div class="col-md-4">
            <h4 class="text-center text-danger fw-bold"><i class="bi bi-fire"></i> New Orders</h4>
            <div class="kds-column" id="col-new">
                <div class="text-center text-muted py-5"><div class="spinner-border text-danger"></div></div>
            </div>
        </div>
        <div class="col-md-4">
            <h4 class="text-center text-warning fw-bold"><i class="bi bi-arrow-repeat"></i> Preparing</h4>
            <div class="kds-column" id="col-preparing">
            </div>
        </div>
        <div class="col-md-4">
            <h4 class="text-center text-success fw-bold"><i class="bi bi-check2-all"></i> Ready</h4>
            <div class="kds-column" id="col-ready">
            </div>
        </div>
    </div>
</div>

<script>
    let audioEnabled = false;
    let lastOrderIds = [];

    // Simple beep sound using Web Audio API
    function playBeep() {
        if (!audioEnabled) return;
        const ctx = new (window.AudioContext || window.webkitAudioContext)();
        const osc = ctx.createOscillator();
        const gainNode = ctx.createGain();
        osc.connect(gainNode);
        gainNode.connect(ctx.destination);
        osc.frequency.value = 800;
        osc.type = "sine";
        gainNode.gain.setValueAtTime(0.1, ctx.currentTime);
        osc.start();
        osc.stop(ctx.currentTime + 0.3);
    }

    document.getElementById('enableAudioBtn').addEventListener('click', function() {
        audioEnabled = !audioEnabled;
        this.innerHTML = audioEnabled ? '<i class="bi bi-volume-up"></i> Sound On' : '<i class="bi bi-volume-mute"></i> Sound Off';
        this.classList.toggle('btn-light', audioEnabled);
        this.classList.toggle('btn-outline-light', !audioEnabled);
        if(audioEnabled) playBeep();
    });

    setInterval(() => {
        document.getElementById('clock').textContent = new Date().toLocaleTimeString();
    }, 1000);

    async function fetchOrders() {
        try {
            const res = await fetch('api/kitchen_orders.php');
            const data = await res.json();
            
            if (data.success) {
                renderOrders(data.orders);
            }
        } catch (e) {
            console.error("Failed to fetch KDS data", e);
        }
    }

    function renderOrders(orders) {
        let cols = {
            'pending': document.getElementById('col-new'),
            'preparing': document.getElementById('col-preparing'),
            'ready': document.getElementById('col-ready')
        };
        
        let htmls = { 'pending': '', 'preparing': '', 'ready': '' };
        let currentIds = [];
        let hasNewOrder = false;

        orders.forEach(o => {
            currentIds.push(o.id);
            if (!lastOrderIds.includes(o.id) && o.status === 'pending') {
                hasNewOrder = true;
            }

            let itemsHtml = o.items.map(i => `<div class="d-flex justify-content-between border-bottom pb-1 mb-1">
                <span><b>${i.quantity}x</b> ${i.name_en}</span>
            </div>`).join('');

            let actionBtn = '';
            if (o.status === 'pending') {
                actionBtn = `<button class="btn btn-warning btn-sm w-100 fw-bold" onclick="updateStatus(${o.id}, 'preparing')">Start Preparing</button>`;
            } else if (o.status === 'preparing') {
                actionBtn = `<button class="btn btn-success btn-sm w-100 fw-bold" onclick="updateStatus(${o.id}, 'ready')">Mark Ready</button>`;
            } else if (o.status === 'ready') {
                actionBtn = `<button class="btn btn-outline-secondary btn-sm w-100" onclick="updateStatus(${o.id}, 'completed')">Complete / Clear</button>`;
            }

            htmls[o.status] += `
                <div class="kds-card status-${o.status}">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <h5 class="fw-bold mb-0">Room ${o.room}</h5>
                        <span class="badge bg-secondary">${o.time}</span>
                    </div>
                    <p class="small text-muted mb-2">Order #${o.id}</p>
                    <div class="mb-3">
                        ${itemsHtml}
                    </div>
                    ${actionBtn}
                </div>
            `;
        });

        cols['pending'].innerHTML = htmls['pending'] || '<p class="text-center text-muted mt-3">No new orders</p>';
        cols['preparing'].innerHTML = htmls['preparing'] || '<p class="text-center text-muted mt-3">No orders preparing</p>';
        cols['ready'].innerHTML = htmls['ready'] || '<p class="text-center text-muted mt-3">No ready orders</p>';

        if (hasNewOrder) {
            playBeep();
        }
        lastOrderIds = currentIds;
    }

    async function updateStatus(id, status) {
        try {
            // Need an API for this
            await fetch('api/update_order_status.php', {
                method: 'POST',
                headers: {'Content-Type': 'application/x-www-form-urlencoded'},
                body: `id=${id}&status=${status}`
            });
            fetchOrders();
        } catch (e) {
            console.error("Failed to update status", e);
        }
    }

    // Initial fetch and poll every 10s
    fetchOrders();
    setInterval(fetchOrders, 10000);
</script>

</body>
</html>
