<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>About Us | Earth Grocer</title>
    <link rel="stylesheet" href="public/css/about_us.css">
</head>

<body>

    <?php include __DIR__ . '/header.php' ?>

    <div class="about-page-wrapper">

        <div class="page-header">
            <h1 class="page-heading">ABOUT US</h1>
            <p class="page-subtitle">The story behind Earth Grocer.</p>
        </div>

        <div class="about-layout">

            <div class="main-content">

                <div class="neo-card">
                    <div class="card-header">
                        <h4 class="card-title">OUR STORY</h4>
                    </div>

                    <div class="card-body-text">
                        <div class="store-block">
                            <p><strong>Founded in 2024, Earth Grocer started with a simple idea: groceries shouldn't be complicated.</strong><br>What began as a small operation in a Selangor warehouse has grown into a trusted daily essential service for thousands of households. We noticed that the modern shopping experience was cluttered with unnecessary noise, hidden fees, and slow delivery times.</p>
                            <img src="public/images/store.jpg" alt="Earth Grocer Store" width="360px" height="240px">
                        </div>
                        <p>
                            We decided to strip it back. No flashy gimmicks, just quality products sourced directly from local farmers and trusted suppliers. We believe in transparency, efficiency, and the power of good food to bring people together.
                        </p>
                        <p>
                            Today, Earth Grocer stands as a testament to the fact that you can have high-quality, organic, and everyday staples delivered with the speed of the digital age, without losing the human touch.
                        </p>

                    </div>
                </div>

                <div class="neo-card">
                    <div class="card-header">
                        <h4 class="card-title">WHAT WE DO</h4>
                    </div>
                    <div class="card-body-text">
                        <p>
                            We curate a selection of the finest local produce and international staples. Our team works around the clock to ensure that the inventory is fresh, the shelves are stocked, and the logistics are seamless.
                        </p>
                        <p>
                            From our <span class="highlight-text">100% Organic Section</span> to our express pantry staples, every item is quality checked before it leaves our door.
                        </p>
                    </div>
                </div>
            </div>

            <div class="sidebar-content">
                <div class="neo-card sidebar-card">
                    <div class="info-block">
                        <div class="logo-block"> <img src="public/images/logo.png" alt="Earth Grocer Logo" width="170px" height="170px">
                        </div>
                        <div class="value-item">
                            <div class="value-content">
                                <div class="value-title"><span class="highlight-text">BUSINESS HOURS</span></div>
                                <div class="value-desc">Mon - Sun: 8AM - 10PM</div>
                            </div>
                        </div>
                        <div class="value-item">
                            <div class="value-content">
                                <div class="value-title"><span class="highlight-text">CONTACT US</span></div>
                                <div class="value-desc">Contact No: 012-3456789</div>
                                <div class="value-desc">Email: earth_grocer@gmail.com</div>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="neo-card">
                    <div class="card-header">
                        <h4 class="card-title">OUR VISION</h4>
                    </div>

                    <div class="values-list">

                        <div class="value-item">
                            <div class="value-content">
                                <div class="value-title"><span class="highlight-text">SUSTAINABILITY</span></div>
                                <div class="value-desc">Reducing plastic waste and supporting eco-friendly packaging initiatives.</div>
                            </div>
                        </div>

                        <div class="value-item">
                            <div class="value-content">
                                <div class="value-title"><span class="highlight-text">COMMUNITY</span></div>
                                <div class="value-desc">Partnering with over 50+ local farmers in the Selangor region.</div>
                            </div>
                        </div>

                        <div class="value-item">
                            <div class="value-content">
                                <div class="value-title"><span class="highlight-text">INTEGRITY</span></div>
                                <div class="value-desc">Honest pricing. No hidden markups. What you see is what you pay.</div>
                            </div>
                        </div>

                    </div>
                </div>
            </div>
        </div>

        <div class="map-section">
            <div class="neo-card map-card">
                <div class="card-header">
                    <h4 class="card-title">FIND US</h4>
                </div>
                <div class="map-wrapper">
                    <iframe
                        src="https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3983.5378121733747!2d101.72398217497151!3d3.215255196759912!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x31cc3843bfb6a031%3A0x2dc5e067aae3ab84!2sTunku%20Abdul%20Rahman%20University%20of%20Management%20and%20Technology%20(TAR%20UMT)!5e0!3m2!1sen!2smy!4v1765380201662!5m2!1sen!2smy"
                        width="100%"
                        height="400"
                        style="border:0;"
                        allowfullscreen=""
                        loading="lazy">
                    </iframe>
                </div>
            </div>
        </div>

    </div>
    <?php include __DIR__ . '/footer.php' ?>
</body>

</html>