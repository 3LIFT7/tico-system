<?php session_start(); ?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="description" content="TICO Services — After-sales protection, shipping & logistics, and money-back policy. Plus 24/7 AI assistant and live technical support.">
    <title>TICO | Services & Buyer Protection</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="services.css?v=<?php echo time(); ?>">
    <link rel="stylesheet" href="assets/css/chat_widget.css?v=<?php echo time(); ?>">
    <!-- Font Awesome Icons -->
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
    <!-- Google Font -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&display=swap" rel="stylesheet">
</head>

<body>

    <!-- Header -->
    <header class="header" id="mainHeader">
        <div class="container header-flex">
            <a href="index.php" class="logo"><span style="color: #ffffff; font-weight: 900; font-size: 2rem; letter-spacing: 2px;">T<span style="color: #f57c00;">I</span>CO</span></a>

            <!-- Mobile Menu Toggle -->
            <button class="header-toggle" id="mobileMenuToggle" aria-label="Toggle navigation">
                <i class="fa-solid fa-bars"></i>
            </button>

            <nav class="nav" id="mainNav">
                <a href="index.php">Home</a>
                <a href="categories.php">Products</a>
                <a href="services.php" class="active">Services</a>
                <a href="about.php">About Us</a>
                <a href="contact.php">Contact</a>
                <?php
                $cart_count = 0;
                if (isset($_SESSION['cart'])) {
                    foreach ($_SESSION['cart'] as $qty) $cart_count += $qty;
                }
                ?>
                <a href="cart.php" class="cart-icon-link" style="position:relative; margin-right: 15px; color:#fff; font-size: 1.2rem; text-decoration: none; display:flex; align-items:center;">
                    <i class="fa-solid fa-cart-shopping"></i>
                    <span id="cartBadgeCount" style="position:absolute; top:-8px; right:-12px; background:#f57c00; color:#fff; font-size:0.75rem; font-weight:bold; border-radius:50%; width:18px; height:18px; display:<?php echo $cart_count > 0 ? 'flex' : 'none'; ?>; align-items:center; justify-content:center;"><?php echo $cart_count; ?></span>
                </a>

                <?php if (isset($_SESSION['user_id'])): ?>
                    <?php
                    $displayName = isset($_SESSION['full_name']) ? $_SESSION['full_name'] : (isset($_SESSION['username']) ? $_SESSION['username'] : 'User');
                    ?>
                    <a href="profile.php" class="user-avatar-link" title="<?php echo htmlspecialchars($displayName); ?>" style="display: flex; align-items: center; gap: 8px; text-decoration: none;">
                        <div class="user-avatar" style="width: 32px; height: 32px; border-radius: 50%; overflow: hidden; display: flex; align-items: center; justify-content: center; background: #f3f4f6;">
                            <?php if (!empty($_SESSION['profile_image'])): ?>
                                <img src="uploads/profiles/<?php echo htmlspecialchars($_SESSION['profile_image']); ?>" alt="Profile" style="width: 100%; height: 100%; object-fit: cover;">
                            <?php else: ?>
                                <i class="fa-regular fa-user" style="color: #9ca3af; font-size: 16px;"></i>
                            <?php endif; ?>
                        </div>
                        <span style="font-size: 0.95rem; font-weight: 500; color: #fff;"><?php echo htmlspecialchars($displayName); ?></span>
                    </a>
                    <a href="logout.php" class="btn-outline btn-logout">
                        <i class="fa-solid fa-right-from-bracket"></i> Logout
                    </a>
                <?php else: ?>
                    <a class="btn-outline" href="auth.php">
                        <i class="fa-solid fa-right-to-bracket"></i> Login
                    </a>
                    <a class="btn" href="auth.php?action=register">
                        <i class="fa-solid fa-user-plus"></i> Register
                    </a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <script>
        const mobileMenuToggle = document.getElementById('mobileMenuToggle');
        const mainNav = document.getElementById('mainNav');
        const header = document.getElementById('mainHeader');

        if (mobileMenuToggle) {
            mobileMenuToggle.addEventListener('click', () => {
                mainNav.classList.toggle('active');
                const icon = mobileMenuToggle.querySelector('i');
                icon.classList.toggle('fa-bars');
                icon.classList.toggle('fa-xmark');
            });
        }

        window.addEventListener('scroll', () => {
            header.classList.toggle('scrolled', window.scrollY > 50);
        });
    </script>

    <!-- 1. Hero -->
    <section class="services-hero">
        <div class="services-hero-grid" aria-hidden="true"></div>
        <div class="services-hero-content container">
            <span class="hero-badge reveal"><i class="fa-solid fa-shield-halved"></i> Buyer Protection</span>
            <h1 class="reveal" style="--reveal-delay:.06s">Services &amp; Buyer Protection</h1>
            <p class="reveal" style="--reveal-delay:.12s">Warranty, shipping, and refund protections — backed by 24/7 AI assistance and live engineering support, so every order is covered end-to-end.</p>
        </div>
        <div class="services-hero-overlay"></div>
    </section>

    <!-- 2. Tabbed Protection Sections -->
    <section class="services-tabs-section">
        <div class="container">
            <div class="services-tabs" role="tablist" aria-label="Service categories">
                <button class="services-tab active" role="tab" aria-selected="true" aria-controls="tab-after-sales" data-tab-target="after-sales">
                    <i class="fa-solid fa-screwdriver-wrench"></i>
                    <span>After-Sales Services</span>
                </button>
                <button class="services-tab" role="tab" aria-selected="false" aria-controls="tab-shipping" data-tab-target="shipping">
                    <i class="fa-solid fa-truck-fast"></i>
                    <span>Shipping &amp; Logistics</span>
                </button>

            </div>

            <!-- ===== AFTER-SALES TAB ===== -->
            <div class="services-tab-panel" id="tab-after-sales" role="tabpanel" data-tab="after-sales">
                <nav class="services-tab-breadcrumb" aria-label="Breadcrumb">
                    <a href="services.php">Services</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>After-Sales protections</span>
                </nav>

                <div class="policy-hero-strip">
                    <div class="phs-icon"><i class="fa-solid fa-screwdriver-wrench"></i></div>
                    <div class="phs-text">
                        <h2>After-Sales protections</h2>
                        <p>Warranty coverage and professional installation &mdash; so your equipment is supported from the moment it arrives.</p>
                    </div>
                </div>

                <!-- Warranty subsection -->
                <h3 class="policy-section-title">1-year warranty</h3>
                <p class="policy-section-lede">
                    Every eligible system is backed for a full year, covering replacement parts, repair support, and direct access to our engineers &mdash; so your equipment stays running with minimal downtime.
                </p>

                <div class="policy-feature-grid policy-feature-grid-3">
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-box-open"></i></div>
                        <h4>Replacement parts</h4>
                        <p>Faulty parts covered under warranty are replaced and shipped to you at no extra cost.</p>
                    </div>
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-wrench"></i></div>
                        <h4>Repair support</h4>
                        <p>Covered repairs are handled or reimbursed under the terms of your warranty.</p>
                    </div>
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-user-headset"></i></div>
                        <h4>1-on-1 tech support</h4>
                        <p>Direct line to a TICO engineer for the full warranty period &mdash; remote diagnosis and guided repair.</p>
                    </div>
                </div>

                <div class="policy-eligibility">
                    <h4><i class="fa-solid fa-circle-check"></i> You are eligible if:</h4>
                    <ul>
                        <li>You ordered and paid through TICO system.</li>
                        <li>You make your claim within the warranty period.</li>
                        <li>The product or category is marked as warranty-eligible<sup>*</sup>.</li>
                    </ul>
                </div>

                <p class="policy-fineprint">
                    <sup>*</sup>Warranty applies to TICO industrial poultry and food-processing systems and their core components. Consumables (filters, belts, lubricants), wear parts, and items damaged by misuse or unauthorised modification are excluded. See your order confirmation for the warranty status of each line item.
                </p>

                <!-- How this service works -->
                <h3 class="policy-section-title" style="margin-top:64px;">How this service works</h3>
                <div class="process-horizontal-layout">
                    <div class="process-step">
                        <div class="process-number"><i class="fa-solid fa-envelope-open-text"></i></div>
                        <h4>1. Submit warranty claim</h4>
                        <p>Open a claim from your order page and describe the issue.</p>
                    </div>
                    <div class="process-divider"><i class="fa-solid fa-chevron-right"></i></div>
                    <div class="process-step">
                        <div class="process-number"><i class="fa-solid fa-user-check"></i></div>
                        <h4>2. Assigned to expert</h4>
                        <p>Your case is routed to a TICO engineer specialised in your equipment.</p>
                    </div>
                    <div class="process-divider"><i class="fa-solid fa-chevron-right"></i></div>
                    <div class="process-step">
                        <div class="process-number"><i class="fa-solid fa-magnifying-glass-chart"></i></div>
                        <h4>3. Diagnosis &amp; plan</h4>
                        <p>We diagnose, propose a solution, and confirm any parts required.</p>
                    </div>
                    <div class="process-divider"><i class="fa-solid fa-chevron-right"></i></div>
                    <div class="process-step">
                        <div class="process-number"><i class="fa-solid fa-circle-check"></i></div>
                        <h4>4. Resolution</h4>
                        <p>Parts shipped or repair reimbursed &mdash; with follow-up to confirm.</p>
                    </div>
                </div>
            </div>

            <!-- ===== SHIPPING & LOGISTICS TAB ===== -->
            <div class="services-tab-panel" id="tab-shipping" role="tabpanel" data-tab="shipping" hidden>
                <nav class="services-tab-breadcrumb" aria-label="Breadcrumb">
                    <a href="services.php">Services</a>
                    <i class="fa-solid fa-chevron-right"></i>
                    <span>Shipping &amp; logistics</span>
                </nav>

                <div class="policy-hero-strip">
                    <div class="phs-icon"><i class="fa-solid fa-truck-fast"></i></div>
                    <div class="phs-text">
                        <h2>Shipping &amp; logistics services</h2>
                        <p>Reduce inventory uncertainty with on-time delivery guarantee and end-to-end tracking via TICO Logistics.</p>
                    </div>
                </div>

                <h3 class="policy-section-title">Delivery by TICO Logistics</h3>
                <p class="policy-section-lede">
                    Expect your order to be delivered by the scheduled date or receive <strong>10%</strong> delay compensation<sup>*</sup>. If your products are damaged or lost during delivery, you're also eligible for compensation.
                </p>

                <div class="policy-feature-grid policy-feature-grid-3">
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-boxes-stacked"></i></div>
                        <h4>Inventory management</h4>
                        <p>Predictable delivery windows so you can plan production runs and stock levels with confidence.</p>
                    </div>
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-coins"></i></div>
                        <h4>Compensation for delays</h4>
                        <p>If TICO Logistics misses the agreed dispatch date, you're entitled to <strong>10%</strong> of the shipping cost back &mdash; credited automatically to your account.</p>
                    </div>
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-arrow-up-right-dots"></i></div>
                        <h4>Simplified process</h4>
                        <p>One contact for booking, customs, and delivery &mdash; tracked from warehouse to your door.</p>
                    </div>
                </div>

                <h3 class="policy-section-title" style="margin-top:56px;">Policy details</h3>
                <div class="policy-feature-grid policy-feature-grid-3">
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-stopwatch"></i></div>
                        <h4>On-time delivery guarantee</h4>
                        <p>Delivery dates are agreed at checkout. Miss the window and we pay back <strong>10% of shipping</strong> automatically &mdash; no claim form required.</p>
                    </div>
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-shield-heart"></i></div>
                        <h4>Damaged or lost in transit</h4>
                        <p>If items arrive damaged or never arrive, claim within <strong>7 days</strong> of delivery for full replacement or refund up to <strong>US$5,000</strong> per shipment.</p>
                    </div>
                    <div class="policy-feature-card">
                        <div class="pfc-icon"><i class="fa-solid fa-location-crosshairs"></i></div>
                        <h4>Tracking &amp; visibility</h4>
                        <p>Every TICO Logistics shipment carries a tracking ID visible in your order detail page from pickup to delivery.</p>
                    </div>
                </div>

                <h3 class="policy-section-title" style="margin-top:56px;">How this service works</h3>
                <div class="process-horizontal-layout">
                    <div class="process-step">
                        <div class="process-number"><i class="fa-solid fa-cart-shopping"></i></div>
                        <h4>1. Place order</h4>
                        <p>Choose TICO Logistics at checkout and confirm the delivery window.</p>
                    </div>
                    <div class="process-divider"><i class="fa-solid fa-chevron-right"></i></div>
                    <div class="process-step">
                        <div class="process-number"><i class="fa-solid fa-warehouse"></i></div>
                        <h4>2. Pickup &amp; dispatch</h4>
                        <p>Goods are collected, packed, and dispatched on the agreed date.</p>
                    </div>
                    <div class="process-divider"><i class="fa-solid fa-chevron-right"></i></div>
                    <div class="process-step">
                        <div class="process-number"><i class="fa-solid fa-route"></i></div>
                        <h4>3. Track in real time</h4>
                        <p>Follow the shipment in your order dashboard until it arrives.</p>
                    </div>
                    <div class="process-divider"><i class="fa-solid fa-chevron-right"></i></div>
                    <div class="process-step">
                        <div class="process-number"><i class="fa-solid fa-house-circle-check"></i></div>
                        <h4>4. Delivery &amp; claim</h4>
                        <p>Sign for delivery. If anything's off, claim within the window &mdash; we handle the rest.</p>
                    </div>
                </div>

                <p class="policy-fineprint" style="margin-top:36px;">
                    <sup>*</sup>Applies to TICO Logistics shipments only. Excludes delays caused by customs clearance, force majeure (strikes, port closures, severe weather), or incorrect / incomplete shipping addresses supplied by the buyer.
                    Available for shipments to Sudan, South Sudan, Egypt, Kenya, Ethiopia, Uganda, and the UAE; oversized industrial systems may require a custom freight quote. Contact technical support for shipments outside these regions.
                </p>
            </div>


        </div>
    </section>

    <!-- Floating support icons (AI assistant + Technical Support) -->
    <div class="support-fab-stack" aria-label="Get support">
        <button type="button" class="support-fab support-fab-ai" id="supportFabAI"
                onclick="openChatWidget()" aria-label="Open AI assistant">
            <i class="fa-solid fa-robot"></i>
            <span class="support-fab-tooltip">AI Assistant</span>
        </button>
        <button type="button" class="support-fab support-fab-human" id="supportFabHuman"
                onclick="toggleTechSupportChat(event)" aria-label="Open technical support">
            <i class="fa-solid fa-headset"></i>
            <span class="support-fab-tooltip">Technical Support</span>
        </button>
    </div>

    <!-- ── AI Chat Widget (powered by shop_assist.php) ── -->
    <div id="chatWidget" class="chat-widget">
        <div class="chat-main" id="chatMain">
            <div class="chat-header">
                <div class="chat-supplier-info">
                    <div style="width:38px;height:38px;border-radius:50%;background:linear-gradient(135deg,#f57c00,#e65100);display:flex;align-items:center;justify-content:center;color:#fff;font-size:18px;">
                        <i class="fa-solid fa-robot"></i>
                    </div>
                    <div class="chat-supplier-text">
                        <strong>TICO AI Assistant</strong>
                        <span><span style="display:inline-block;width:7px;height:7px;background:#22c55e;border-radius:50%;margin-right:4px;"></span> Online &middot; replies instantly</span>
                    </div>
                </div>
                <div class="chat-header-actions">
                    <button onclick="closeChatWidget()" aria-label="Close chat"><i class="fa-solid fa-times"></i></button>
                </div>
            </div>

            <div class="chat-body" id="chatBody">
                <div class="chat-secure-notice">
                    <i class="fa-solid fa-shield-halved"></i> Chats are private to your TICO session.
                </div>

                <div id="chatMessagesView"></div>
            </div>

            <div class="chat-footer">
                <form id="chatForm" onsubmit="handleSendChat(event)">
                    <input type="hidden" id="chatProductId" value="">
                    <div class="chat-input-wrapper">
                        <textarea id="chatInputMsg" placeholder="Ask about shipping, refunds, products, anything..." required></textarea>
                    </div>
                    <div class="chat-footer-actions">
                        <button type="submit" class="btn-chat-send">Send</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Technical Support Side Panel -->
    <div id="panelOverlay" class="panel-overlay" onclick="toggleTechSupportChat(event)"></div>
    <div id="techSupportPanel" class="tech-support-panel">
        <button class="ts-close-btn" onclick="toggleTechSupportChat(event)">
            <i class="fa-solid fa-xmark"></i>
        </button>

        <?php if (!isset($_SESSION['user_id'])): ?>
            <div class="ts-panel-content ts-login-prompt">
                <i class="fa-solid fa-lock" style="font-size: 3rem; color: var(--primary-color); margin-bottom: 20px;"></i>
                <h3 style="font-weight: 700; color: #1e293b; font-size: 1.3rem;">Registered Users Only</h3>
                <p style="color: #64748b; font-size: 0.95rem; margin-bottom: 24px; text-align: center;">Live technical support chat is available exclusively to registered TICO customers.</p>
                <a href="auth.php?redirect=services.php" class="btn" style="width: 100%; text-align: center;">
                    <i class="fa-solid fa-right-to-bracket"></i> Log In to Chat
                </a>
            </div>
        <?php else: ?>
            <div class="ts-panel-content ts-chat-wrapper">
                <div class="ts-chat-header">
                    <i class="fa-solid fa-user-astronaut" style="font-size: 1.5rem;"></i>
                    <div>
                        <h3 style="margin:0; font-size: 1.1rem; color: #fff; font-weight: 700;">TICO Engineering Support</h3>
                        <div style="font-size: 0.8rem; opacity: 0.9;">
                            <span style="display: inline-block; width: 8px; height: 8px; background: #22c55e; border-radius: 50%; margin-right: 4px;"></span> Online
                        </div>
                    </div>
                </div>

                <div class="ts-chat-messages" id="tsChatWindow">
                    <div style="text-align: center; color: #94a3b8; font-size: 0.85rem; margin-bottom: 10px;">
                        Chat started. A technician will be with you shortly.
                    </div>
                </div>

                <div class="ts-chat-input-area">
                    <textarea id="tsChatInput" class="ts-chat-input" placeholder="Type your message..." onkeypress="handleTsEnter(event)"></textarea>
                    <button id="tsSendBtn" class="ts-chat-send-btn" onclick="sendTsMessage()">
                        <i class="fa-solid fa-paper-plane"></i>
                    </button>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <style>
        /* === Tech Support Side Panel (scoped to avoid colliding with .chat-widget) === */
        .panel-overlay {
            position: fixed;
            top: 0;
            left: 0;
            width: 100vw;
            height: 100vh;
            background: rgba(15, 23, 42, 0.4);
            backdrop-filter: blur(4px);
            z-index: 9998;
            opacity: 0;
            visibility: hidden;
            transition: all 0.3s ease;
        }
        .panel-overlay.open { opacity: 1; visibility: visible; }
        .tech-support-panel {
            position: fixed;
            top: 0;
            left: 0;
            width: 380px;
            height: 100vh;
            background: #fff;
            box-shadow: 4px 0 25px rgba(0,0,0,0.15);
            z-index: 9999;
            transform: translateX(-100%);
            transition: transform 0.3s cubic-bezier(0.25, 0.8, 0.25, 1);
            display: flex;
            flex-direction: column;
            border-right: 1px solid #e2e8f0;
        }
        .tech-support-panel.open { transform: translateX(0); }
        .ts-close-btn {
            position: absolute;
            top: 15px;
            right: 15px;
            background: rgba(0,0,0,0.05);
            border: none;
            width: 32px; height: 32px;
            border-radius: 50%;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #64748b;
            transition: all 0.2s;
            z-index: 10;
        }
        .ts-close-btn:hover { background: rgba(0,0,0,0.1); color: #1e293b; }
        .ts-panel-content { flex-grow: 1; display: flex; flex-direction: column; height: 100%; }
        .ts-login-prompt { justify-content: center; align-items: center; padding: 40px; }
        .ts-chat-wrapper { background: #f8fafc; }
        .ts-chat-header {
            background: linear-gradient(135deg, var(--primary-color), var(--primary-hover));
            color: #fff;
            padding: 20px 45px 20px 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.1);
        }
        .ts-chat-messages {
            flex-grow: 1;
            padding: 20px;
            overflow-y: auto;
            display: flex;
            flex-direction: column;
            gap: 12px;
        }
        .ts-chat-bubble {
            max-width: 85%;
            padding: 10px 14px;
            border-radius: 12px;
            font-size: 0.9rem;
            line-height: 1.4;
            position: relative;
            word-wrap: break-word;
        }
        .ts-chat-bubble.buyer {
            background: var(--primary-color);
            color: #fff;
            align-self: flex-end;
            border-bottom-right-radius: 4px;
        }
        .ts-chat-bubble.supplier {
            background: #fff;
            color: #1e293b;
            align-self: flex-start;
            border: 1px solid #e2e8f0;
            border-bottom-left-radius: 4px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.02);
        }
        .ts-chat-time {
            font-size: 0.7rem;
            opacity: 0.8;
            margin-top: 4px;
            text-align: right;
            display: block;
        }
        .ts-chat-input-area {
            padding: 15px;
            background: #fff;
            border-top: 1px solid #e2e8f0;
            display: flex;
            gap: 10px;
        }
        .ts-chat-input {
            flex-grow: 1;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 10px 14px;
            font-family: 'Inter', sans-serif;
            font-size: 0.9rem;
            transition: all 0.2s;
            resize: none;
            height: 44px;
            background: #f8fafc;
        }
        .ts-chat-input:focus {
            outline: none;
            border-color: var(--primary-color);
            background: #fff;
            box-shadow: 0 0 0 3px rgba(245, 124, 0, 0.1);
        }
        .ts-chat-send-btn {
            background: var(--primary-color);
            color: #fff;
            border: none;
            border-radius: 8px;
            width: 44px;
            height: 44px;
            cursor: pointer;
            transition: background 0.2s;
            display: flex;
            align-items: center;
            justify-content: center;
        }
        .ts-chat-send-btn:hover { background: var(--primary-hover); }
        .ts-chat-send-btn:disabled { opacity: 0.7; cursor: not-allowed; }
        @media (max-width: 480px) {
            .tech-support-panel { width: 100%; border-right: none; }
        }
    </style>

    <script>
        // ===== Tab switching =====
        (function initTabs() {
            const tabs = document.querySelectorAll('.services-tab');
            const panels = document.querySelectorAll('.services-tab-panel');

            function activate(targetName, opts) {
                opts = opts || {};
                let found = false;
                tabs.forEach(t => {
                    const isActive = t.dataset.tabTarget === targetName;
                    t.classList.toggle('active', isActive);
                    t.setAttribute('aria-selected', isActive ? 'true' : 'false');
                    if (isActive) found = true;
                });
                if (!found) targetName = 'after-sales';
                panels.forEach(p => {
                    p.hidden = p.dataset.tab !== targetName;
                });
                if (opts.updateUrl) {
                    const url = new URL(window.location.href);
                    url.searchParams.set('tab', targetName);
                    history.replaceState({}, '', url);
                }
            }

            tabs.forEach(tab => {
                tab.addEventListener('click', () => activate(tab.dataset.tabTarget, { updateUrl: true }));
            });

            // Keyboard navigation
            const tablist = document.querySelector('.services-tabs');
            if (tablist) {
                tablist.addEventListener('keydown', e => {
                    const tabArr = Array.from(tabs);
                    const idx = tabArr.indexOf(document.activeElement);
                    if (idx < 0) return;
                    if (e.key === 'ArrowRight') {
                        e.preventDefault();
                        tabArr[(idx + 1) % tabArr.length].focus();
                        tabArr[(idx + 1) % tabArr.length].click();
                    } else if (e.key === 'ArrowLeft') {
                        e.preventDefault();
                        const prev = (idx - 1 + tabArr.length) % tabArr.length;
                        tabArr[prev].focus();
                        tabArr[prev].click();
                    }
                });
            }

            // Initial state from ?tab=, #hash, or default
            const params = new URLSearchParams(window.location.search);
            let initial = params.get('tab');
            const hash = window.location.hash.replace('#', '');
            if (!initial) {
                if (hash === 'shipping' || hash === 'refund') initial = hash;
                else if (hash === 'warranty') initial = 'after-sales';
            }
            activate(initial || 'after-sales');
        })();
    </script>

    <script>
        // ===== Technical Support Panel chat (posts to api/chat_api.php) =====
        function toggleTechSupportChat(e) {
            if (e) e.preventDefault();
            const panel = document.getElementById('techSupportPanel');
            const overlay = document.getElementById('panelOverlay');
            panel.classList.toggle('open');
            if (overlay) overlay.classList.toggle('open');

            if (panel.classList.contains('open')) {
                <?php if (isset($_SESSION['user_id'])): ?>
                fetchTsMessages();
                if (!window.tsPollInterval) {
                    window.tsPollInterval = setInterval(fetchTsMessages, 2000);
                }
                <?php endif; ?>
            } else {
                if (window.tsPollInterval) {
                    clearInterval(window.tsPollInterval);
                    window.tsPollInterval = null;
                }
            }
        }

        <?php if (isset($_SESSION['user_id'])): ?>
        const tsChatWindow = document.getElementById('tsChatWindow');
        const tsChatInput  = document.getElementById('tsChatInput');
        const tsSendBtn    = document.getElementById('tsSendBtn');
        let tsLastMessageCount = 0;

        function tsScrollToBottom() {
            tsChatWindow.scrollTop = tsChatWindow.scrollHeight;
        }
        function tsFormatTime(dateStr) {
            const d = new Date(dateStr);
            return d.toLocaleTimeString([], {hour: '2-digit', minute:'2-digit'});
        }
        function tsEscapeHtml(unsafe) {
            return (unsafe || '').toString()
                .replace(/&/g, "&amp;")
                .replace(/</g, "&lt;")
                .replace(/>/g, "&gt;")
                .replace(/"/g, "&quot;")
                .replace(/'/g, "&#039;")
                .replace(/\n/g, "<br>");
        }

        async function fetchTsMessages() {
            try {
                const res = await fetch('api/chat_api.php?action=get');
                const data = await res.json();
                if (data.success && data.messages.length > tsLastMessageCount) {
                    let html = '<div style="text-align: center; color: #94a3b8; font-size: 0.85rem; margin-bottom: 10px;">Chat started. A technician will be with you shortly.</div>';
                    data.messages.forEach(msg => {
                        const bubbleClass = msg.sender_type === 'buyer' ? 'buyer' : 'supplier';
                        html += `<div class="ts-chat-bubble ${bubbleClass}">${tsEscapeHtml(msg.message)}<span class="ts-chat-time">${tsFormatTime(msg.created_at)}</span></div>`;
                    });
                    tsChatWindow.innerHTML = html;
                    tsScrollToBottom();
                    tsLastMessageCount = data.messages.length;
                }
            } catch (err) {
                console.error('Error fetching messages:', err);
            }
        }

        async function sendTsMessage() {
            const msg = tsChatInput.value.trim();
            if (!msg) return;
            tsChatInput.value = '';
            tsSendBtn.disabled = true;
            try {
                const formData = new FormData();
                formData.append('action', 'send');
                formData.append('message', msg);
                const res = await fetch('api/chat_api.php', { method: 'POST', body: formData });
                const data = await res.json();
                if (data.success) {
                    await fetchTsMessages();
                } else {
                    alert("Failed to send message.");
                }
            } catch (err) {
                console.error('Error sending message:', err);
            } finally {
                tsSendBtn.disabled = false;
                tsChatInput.focus();
            }
        }

        function handleTsEnter(e) {
            if (e.key === 'Enter' && !e.shiftKey) {
                e.preventDefault();
                sendTsMessage();
            }
        }
        <?php endif; ?>
    </script>

    <!-- Scroll reveal — staggers content cards into view -->
    <script>
        (function initReveal() {
            const reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            // Auto-tag the key content blocks so the markup stays clean
            const groups = [
                ['.policy-hero-strip'],
                ['.policy-section-title', '.policy-section-lede'],
                ['.policy-feature-card', '.process-step', '.policy-eligibility'],
            ];
            groups.forEach(sel => {
                document.querySelectorAll(sel.join(',')).forEach((el, i) => {
                    el.classList.add('reveal');
                    el.style.setProperty('--reveal-delay', (Math.min(i, 6) * 0.07) + 's');
                });
            });

            const revealables = document.querySelectorAll('.reveal');
            if (reduce || !('IntersectionObserver' in window)) {
                revealables.forEach(el => el.classList.add('is-visible'));
                return;
            }
            const io = new IntersectionObserver((entries, obs) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        entry.target.classList.add('is-visible');
                        obs.unobserve(entry.target);
                    }
                });
            }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });
            revealables.forEach(el => io.observe(el));
        })();
    </script>

    <!-- Tell the chat widget to use the AI backend (shop_assist.php) instead of human chat_api.php -->
    <script>window.CHAT_MODE = 'ai';</script>
    <script src="assets/js/chat_widget.js?v=<?php echo time(); ?>"></script>
</body>

</html>
<?php include_once 'includes/footer.php'; ?>