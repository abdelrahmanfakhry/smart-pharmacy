<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Smart Pharmacy</title>
    <link rel="icon" type="image/png" href="images/icon.png">
    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <style>
        :root{
            --dark:#0B0F14;
            --dark-card:#121A24;
            --dark-border:#223042;
            --primary:#2563eb;
            --primary-hover:#1d4ed8;
            --accent:#FFB000;
            --accent-hover:#E08A00;
            --text:#EAF2FF;
            --muted:#9AA8BA;
            --page:#f4f8ff;
            --card:#ffffff;
            --border:#e2e8f0;
            --shadow:0 22px 50px rgba(15,23,42,.12);
            --radius:24px;
        }

        *{box-sizing:border-box}
        html{scroll-behavior:smooth}

        body{
            margin:0;
            font-family:Arial,Helvetica,sans-serif;
            background:linear-gradient(180deg,#eef4ff 0%,#f8fbff 100%);
            color:#0f172a;
        }

        .topbar{
            background:rgba(11,15,20,.96);
            border-bottom:1px solid rgba(34,48,66,.95);
            box-shadow:0 10px 28px rgba(0,0,0,.16);
        }

        .brand{
            display:flex;
            align-items:center;
            gap:12px;
            text-decoration:none;
            color:var(--text);
            font-weight:800;
        }

        .brand img{
            width:44px;
            height:44px;
            border-radius:14px;
            background:rgba(255,176,0,.08);
            padding:7px;
            border:1px solid rgba(255,255,255,.06);
        }

        .brand-title{
            line-height:1.05;
            font-size:18px;
        }

        .brand-title small{
            display:block;
            font-size:11px;
            color:var(--muted);
            text-transform:uppercase;
            letter-spacing:.7px;
            margin-top:4px;
            font-weight:700;
        }

        .nav-actions{
            display:flex;
            align-items:center;
            gap:10px;
        }

        .btn-nav-outline,
        .btn-nav-main,
        .hero-btn-main,
        .hero-btn-soft,
        .cta-btn-main,
        .cta-btn-soft{
            display:inline-flex;
            align-items:center;
            justify-content:center;
            text-decoration:none;
            font-weight:800;
            border-radius:14px;
            transition:.2s ease;
            white-space:nowrap;
        }

        .btn-nav-outline{
            background:transparent;
            color:var(--text);
            border:1px solid #334155;
            padding:10px 16px;
            min-width:150px;
        }

        .btn-nav-outline:hover{
            text-decoration:none;
            color:#fff;
            border-color:var(--primary);
            background:rgba(37,99,235,.12);
        }

        .btn-nav-main{
            background:var(--primary);
            color:#fff;
            border:1px solid var(--primary);
            padding:10px 16px;
            min-width:150px;
        }

        .btn-nav-main:hover{
            background:var(--primary-hover);
            border-color:var(--primary-hover);
            color:#fff;
            text-decoration:none;
        }

        .hero{
            position:relative;
            overflow:hidden;
            min-height:86vh;
            display:flex;
            align-items:center;
            background:
                linear-gradient(135deg, rgba(11,15,20,.90), rgba(18,26,36,.82)),
                url('images/vjv.png') center/cover no-repeat;
            color:var(--text);
        }

        .hero::before,
        .hero::after{
            content:"";
            position:absolute;
            border-radius:999px;
            background:rgba(255,255,255,.05);
        }

        .hero::before{
            width:340px;
            height:340px;
            right:-100px;
            top:-90px;
        }

        .hero::after{
            width:220px;
            height:220px;
            right:8%;
            bottom:-90px;
        }

        .hero-badge{
            display:inline-block;
            padding:8px 14px;
            border-radius:999px;
            background:rgba(37,99,235,.16);
            color:#93c5fd;
            border:1px solid rgba(147,197,253,.18);
            font-size:13px;
            font-weight:700;
            margin-bottom:18px;
        }

        .hero h1{
            font-size:48px;
            line-height:1.12;
            font-weight:800;
            margin-bottom:18px;
            max-width:760px;
        }

        .hero p{
            font-size:17px;
            line-height:1.7;
            color:var(--muted);
            max-width:690px;
            margin-bottom:26px;
        }

        .hero-actions{
            display:flex;
            flex-wrap:wrap;
            gap:12px;
        }

        .hero-btn-main{
            background:var(--primary);
            color:#fff;
            border:1px solid var(--primary);
            padding:12px 20px;
            min-width:190px;
        }

        .hero-btn-main:hover{
            background:var(--primary-hover);
            border-color:var(--primary-hover);
            color:#fff;
            text-decoration:none;
        }

        .hero-btn-soft{
            background:rgba(255,255,255,.04);
            color:var(--text);
            border:1px solid rgba(255,255,255,.14);
            padding:12px 18px;
            min-width:190px;
        }

        .hero-btn-soft:hover{
            background:rgba(255,255,255,.08);
            color:#fff;
            text-decoration:none;
            border-color:rgba(255,255,255,.2);
        }

        .hero-panel{
            background:rgba(255,255,255,.05);
            border:1px solid rgba(255,255,255,.08);
            border-radius:28px;
            padding:28px;
            box-shadow:0 20px 40px rgba(0,0,0,.18);
            backdrop-filter:blur(8px);
        }

        .hero-panel-icon{
            width:68px;
            height:68px;
            border-radius:20px;
            display:inline-flex;
            align-items:center;
            justify-content:center;
            background:rgba(255,176,0,.14);
            color:var(--accent);
            font-size:28px;
            margin-bottom:16px;
        }

        .hero-panel h4{
            font-weight:800;
            margin-bottom:12px;
            font-size:30px;
        }

        .hero-panel p{
            margin:0;
            color:var(--muted);
            font-size:16px;
            line-height:1.7;
        }

        .section{
            padding:76px 0;
        }

        .section-title{
            font-size:34px;
            font-weight:800;
            margin-bottom:10px;
            color:#0f172a;
        }

        .section-subtitle{
            color:#64748b;
            max-width:760px;
            margin-bottom:30px;
        }

        .feature-card{
            background:var(--card);
            border:1px solid var(--border);
            border-radius:24px;
            padding:24px;
            height:100%;
            box-shadow:var(--shadow);
            transition:.2s ease;
        }

        .feature-card:hover{
            transform:translateY(-5px);
            box-shadow:0 26px 52px rgba(15,23,42,.14);
        }

        .feature-icon{
            width:58px;
            height:58px;
            border-radius:18px;
            display:flex;
            align-items:center;
            justify-content:center;
            background:#eff6ff;
            color:var(--primary);
            font-size:24px;
            margin-bottom:16px;
        }

        .feature-card h4{
            font-weight:800;
            font-size:24px;
            margin-bottom:10px;
        }

        .feature-card p{
            color:#64748b;
            margin:0;
            line-height:1.7;
        }

        .mini-stats{
            margin-top:10px;
        }

        .mini-stat{
            background:#fff;
            border:1px solid var(--border);
            border-radius:20px;
            padding:18px;
            box-shadow:var(--shadow);
            height:100%;
        }

        .mini-stat strong{
            display:block;
            font-size:26px;
            font-weight:800;
            color:#0f172a;
        }

        .mini-stat span{
            color:#64748b;
            font-weight:700;
            font-size:14px;
        }

        .cta-band{
            background:linear-gradient(135deg,#0f172a 0%,#1d4ed8 62%,#38bdf8 100%);
            color:#fff;
            border-radius:30px;
            padding:36px;
            box-shadow:var(--shadow);
        }

        .cta-band h3{
            font-size:40px;
            font-weight:800;
            margin-bottom:10px;
        }

        .cta-band p{
            color:rgba(255,255,255,.88);
            margin-bottom:0;
            font-size:18px;
        }

        .cta-actions{
            display:flex;
            justify-content:flex-end;
            align-items:center;
            gap:12px;
            flex-wrap:wrap;
        }

        .cta-btn-main{
            background:#fff;
            color:#0f172a;
            border:1px solid #fff;
            padding:12px 20px;
            min-width:180px;
        }

        .cta-btn-main:hover{
            background:#f8fafc;
            color:#0f172a;
            text-decoration:none;
        }

        .cta-btn-soft{
            background:rgba(255,255,255,.08);
            color:#fff;
            border:1px solid rgba(255,255,255,.18);
            padding:12px 20px;
            min-width:180px;
        }

        .cta-btn-soft:hover{
            background:rgba(255,255,255,.14);
            color:#fff;
            text-decoration:none;
        }

        .footer-clean{
            background:#0B0F14;
            color:var(--text);
            margin-top:40px;
            border-top:1px solid rgba(34,48,66,.95);
        }

        .footer-clean .muted{
            color:var(--muted);
        }

        @media (max-width:991px){
            .navbar-collapse{
                padding-top:14px;
            }

            .nav-actions{
                margin-top:12px;
                width:100%;
                flex-direction:column;
                align-items:stretch;
            }

            .nav-actions a{
                width:100%;
                min-width:0;
            }

            .hero{
                min-height:auto;
                padding:84px 0;
            }

            .hero h1{
                font-size:38px;
            }

            .hero-panel{
                margin-top:22px;
            }

            .hero-actions a{
                min-width:0;
                width:100%;
            }

            .cta-band h3{
                font-size:32px;
            }

            .cta-actions{
                justify-content:flex-start;
                margin-top:18px;
            }

            .cta-actions a{
                width:100%;
                min-width:0;
            }
        }

        @media (max-width:575px){
            .hero h1{
                font-size:32px;
            }

            .hero p{
                font-size:16px;
            }

            .section{
                padding:58px 0;
            }

            .section-title{
                font-size:28px;
            }

            .feature-card h4{
                font-size:22px;
            }
        }
    </style>
</head>
<body>

<nav class="topbar navbar navbar-expand-lg navbar-dark">
    <div class="container py-2">
        <a class="brand" href="front_page.php">
            <img src="images/logo.png" alt="Smart Pharmacy Logo">
            <div class="brand-title">
                <span>Smart Pharmacy</span>
                <small>smart medical platform</small>
            </div>
        </a>

        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#frontNavbar" aria-controls="frontNavbar" aria-expanded="false" aria-label="Toggle navigation">
            <span class="navbar-toggler-icon"></span>
        </button>

        <div class="collapse navbar-collapse" id="frontNavbar">
            <div class="ml-auto nav-actions">
                <a class="btn-nav-outline" href="customer_pages/customer_login.php">Customer Login</a>
                <a class="btn-nav-main" href="pharmacy_pages/login.php">Pharmacy Login</a>
            </div>
        </div>
    </div>
</nav>

<section class="hero">
    <div class="container position-relative">
        <div class="row align-items-center">
            <div class="col-lg-7">
                <span class="hero-badge">Smart pharmacy experience</span>
                <h1>Smarter access, easier ordering, and better pharmacy service in one place.</h1>
                <p>
                    Browse medicines, place orders, track delivery status, and connect customers with pharmacies through a cleaner and more reliable healthcare platform.
                </p>

                <div class="hero-actions">
                    <a class="hero-btn-main" href="customer_pages/register.php">
                        <i class="fa fa-user-plus mr-2"></i>Create Account
                    </a>
                    <a class="hero-btn-soft" href="customer_pages/products.php?type=general_purpose">
                        <i class="fa fa-medkit mr-2"></i>Browse Products
                    </a>
                    <a class="hero-btn-soft" href="customer_pages/find_pharmacies.php">
                        <i class="fa fa-map-marker mr-2"></i>Find Pharmacy
                    </a>
                </div>
            </div>

            <div class="col-lg-5 mt-4 mt-lg-0">
                <div class="hero-panel">
                    <div class="hero-panel-icon"><i class="fa fa-heartbeat"></i></div>
                    <h4>Smart healthcare flow</h4>
                    <p>
                        Customer ordering, pharmacy inventory, order tracking, substitute search, and pharmacy finder are combined in one clearer workflow.
                    </p>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="section">
    <div class="container">
        <h2 class="section-title">Core services</h2>
        <p class="section-subtitle">
            Built to support customers and pharmacies with a more organized digital experience and clearer access to the tools they actually use.
        </p>

        <div class="row">
            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa fa-shopping-cart"></i></div>
                    <h4>Customer ordering</h4>
                    <p>
                        Customers can create accounts, browse medicines, manage cart items, place orders, and track each order status from one modern flow.
                    </p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa fa-medkit"></i></div>
                    <h4>Pharmacy management</h4>
                    <p>
                        Pharmacies can add medicines, manage stock, review customer orders, update delivery status, and monitor sales from one cleaner dashboard.
                    </p>
                </div>
            </div>

            <div class="col-lg-4 col-md-6 mb-4">
                <div class="feature-card">
                    <div class="feature-icon"><i class="fa fa-lightbulb-o"></i></div>
                    <h4>Smart tools</h4>
                    <p>
                        Substitute search, disease predictor, and pharmacy finder help users reach medicines faster with a more practical experience.
                    </p>
                </div>
            </div>
        </div>

        <div class="row mini-stats">
            <div class="col-md-4 mb-4">
                <div class="mini-stat">
                    <strong>Customer Area</strong>
                    <span>Ordering, tracking, and account flow</span>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="mini-stat">
                    <strong>Pharmacy Panel</strong>
                    <span>Inventory, orders, and reporting tools</span>
                </div>
            </div>
            <div class="col-md-4 mb-4">
                <div class="mini-stat">
                    <strong>Find Pharmacy</strong>
                    <span>Ready as the main path for maps integration</span>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="pb-5">
    <div class="container">
        <div class="cta-band">
            <div class="row align-items-center">
                <div class="col-lg-8">
                    <h3>Ready to start with Smart Pharmacy?</h3>
                    <p>Choose the path that matches your role and continue through the main pharmacy flow.</p>
                </div>
                <div class="col-lg-4 mt-3 mt-lg-0">
                    <div class="cta-actions">
                        <a class="cta-btn-main" href="customer_pages/customer_login.php">Customer Area</a>
                        <a class="cta-btn-soft" href="pharmacy_pages/login.php">Pharmacy Area</a>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<footer class="footer-clean py-4">
    <div class="container d-flex justify-content-between flex-wrap align-items-center">
        <span>Smart Pharmacy</span>
        <span class="muted">Smart pharmacy system</span>
    </div>
</footer>

<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/popper.js@1.16.1/dist/umd/popper.min.js"></script>
<script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
</body>
</html>