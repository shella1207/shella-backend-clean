const { useState, useEffect } = React;
const ReactDOM = window.ReactDOM;

const LandingPage = () => {
    return (
        <section className='App-container'>
            <Header />
            <div className={"bigcontainer"}>
                <Hero />
                <AppDownload />
                <DateCalculation />
                <RegisterContainer />
                <GetApp />
                <Footer />
                <ScrollToTop />
            </div>
        </section>
    );
};

function Header() {
    const [showHeader, setShowHeader] = useState(true);

    const handleScroll = () => {
        if (window.scrollY > 50) {
            setShowHeader(false);
        } else {
            setShowHeader(true);
        }
    };

    useEffect(() => {
        window.addEventListener('scroll', handleScroll);
        return () => {
            window.removeEventListener('scroll', handleScroll);
        };
    }, []);

    return (
        <header className={`header ${showHeader ? 'visible' : 'hidden'}`}>
            <div className="logo">
                <img src="/public/img/Shellalogo.png" alt="Shella company logo" />
            </div>
            <div className="header-btn">
                <img src="/public/img/saudiarabia.png" alt="Flag of Saudi Arabia" />
                <span>العربية</span>
                <button aria-label="تغيير اللغة">
                    <i className="fas fa-chevron-down" style={{ fontSize: '24px', color: '#2ecc71' }}></i>
                </button>
            </div>
        </header>
    );
}

function Hero() {
    return (
        <section className="hero-section">
            <div className="hero-title fade-in">
                <h1>
                    مع <span>شلة</span> كل احتياجاتك بضغطة زر
                </h1>
                <h2>
                    أكثر من
                     <span> 60,000 </span>
                     مطعم ومتجر
                </h2>
            </div>
            <button className="slide-up" aria-label="تصفح جميع المطاعم والمتاجر الآن">
                تصفح الآن
            </button>
        </section>
    );
}

function AppDownload() {
    return (
        <section className="underhero slideUp my-2" aria-labelledby="app-download-title">
            <div className="under-hero-container">
                <div className="under-hero-right">
                    <h2 id="app-download-title">تطبيق الجوال</h2>
                    <h3>حمل تطبيق شلة على جوالك واطلب بضغطة زر</h3>
                    <div className="under-hero-right-links">
                        <a
                            href="https://www.apple.com/app-store/"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="تحميل تطبيق شلة من App Store"
                        >
                            <img src="/public/img/Badge1.webp" alt="تحميل من App Store" loading="lazy" />
                        </a>
                        <a
                            href="https://play.google.com/store"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="تحميل تطبيق شلة من Google Play"
                        >
                            <img src="/public/img/Badge2.webp" alt="تحميل من Google Play" loading="lazy" />
                        </a>
                        <a
                            href="https://appgallery.huawei.com/"
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label="تحميل تطبيق شلة من App Gallery"
                        >
                            <img src="/public/img/Badge3.webp" alt="تحميل من App Gallery" loading="lazy" />
                        </a>
                    </div>
                </div>
                <div className="under-hero-left">
                    <img
                        src="/public/img/godot-icon.png"
                        alt="شعار تطبيق شلة"
                        className="under-hero-left-img2"
                        loading="lazy"
                    />
                </div>
            </div>
        </section>
    );
}

function DateCalculation() {
    return (
        <section className="date-calculation" aria-labelledby="date-calculation-title">
            <div className="date-calculation-container">
                <div className="date-calculation-part1 slide-right">
                    <div>
                        <h2 id="date-calculation-title">مع قيدها</h2>
                        <h3>لا تحسب كم باقي على الراتب</h3>
                        <p>شوف كم ناقصك في بيتك مقاضي واحنا نعطيك علي الراتب!</p>
                        <a
                            href="/KaidhaService/apply"
                            rel="noopener noreferrer"
                            aria-label="سجل الآن للحصول على المزيد من التفاصيل"
                            className="date-calculation-link"
                        >
                            سجل الآن
                        </a>
                    </div>
                </div>
                <div className="date-calculation-part2 slide-left">
                    <img
                        src="/public/img/date 1.webp"
                        alt="تقويم يوضح الأيام المتبقية حتى الراتب"
                        loading="lazy"
                    />
                </div>
            </div>
        </section>
    );
}

function RegisterContainer() {
    return (
      <section className="register-container" aria-label="خيارات التسجيل في شلة">
        <div className="register-container-wrapper">
          <div className="register-container-gray1 first-Fadein">
            <div className="register-container-img">
              <img
                src="/public/img/marketeq_job.png"
                alt="رمز التسجيل كمطعم أو متجر"
                loading="lazy"
              />
            </div>
            <div className="register-container-title">
              <div className="register-container-title-p">
                <h2 className="register-container-title-1">
                  سجل مطعمك أو متجرك
                </h2>
                <p className="register-container-title-2">
                  قم بتوسعة نشاطك بالوصول إلى عملاء أكثر معنا
                </p>
              </div>
              <div className="register-container-title-link">
                <a
                  href="/vendor/view"
                  rel="noopener noreferrer"
                  aria-label="سجل الآن كمطعم أو متجر"
                  className="register-link"
                >
                  <i
                    className="fas fa-chevron-right"
                    style={{
                      fontSize: "0.8rem",
                      color: "#2D3633",
                      marginLeft: "20px",
                      backgroundColor: "#fa9d2b",
                      padding: "0.18rem",
                      borderRadius: "4px",
                    }}
                  ></i>
                  سجل الآن
                </a>
              </div>
            </div>
          </div>

          <div className="register-container-white1 second-Fadein">
            <div className="register-container-img">
              <img src="/public/img/bx_car.png" alt="رمز التسجيل كمندوب توصيل" loading="lazy" />
            </div>
            <div className="register-container-title">
              <div className="register-container-title-p">
                <h2 className="register-container-title-1">سجل كمندوب توصيل</h2>
                <p className="register-container-title-2">
                  كن مندوب توصيل واكسب دخلاً إضافياً معنا
                </p>
              </div>
              <div className="register-container-title-link">
                <a
                  href="/deliveryman/view"
                  rel="noopener noreferrer"
                  aria-label="سجل الآن كمندوب توصيل"
                  className="register-link"
                >
                  <i
                    className="fas fa-chevron-right"
                    style={{
                      fontSize: "0.8rem",
                      color: "#2D3633",
                      marginLeft: "20px",
                      backgroundColor: "#fa9d2b",
                      padding: "0.18rem",
                      borderRadius: "4px",
                    }}
                  ></i>
                  سجل الآن
                </a>
              </div>
            </div>
          </div>

          <div className="register-container-white2 third-Fadein">
            <div className="register-container-img">
              <img
                src="/public/img/solar_money-bag-linear.png"
                alt="رمز التسجيل كمستثمر في شلة"
                loading="lazy"
              />
            </div>
            <div className="register-container-title">
              <div className="register-container-title-p">
                <h2 className="register-container-title-1">
                  سجل الآن كمستثمر في شلة
                </h2>
                <p className="register-container-title-2">
                  قم بالاستثمار في شركتنا وتعرف على مزايا الاستثمار
                </p>
              </div>
              <div className="register-container-title-link">
                <a
                  href="/investor/apply"
                  rel="noopener noreferrer"
                  aria-label="سجل الآن كمطعم أو متجر"
                  className="register-link"
                >
                  <i
                    className="fas fa-chevron-right"
                    style={{
                      fontSize: "0.8rem",
                      color: "#2D3633",
                      marginLeft: "20px",
                      backgroundColor: "#fa9d2b",
                      padding: "0.18rem",
                      borderRadius: "4px",
                    }}
                  ></i>
                  سجل الآن
                </a>
              </div>
            </div>
          </div>

          <div className="register-container-gray2 fourth-Fadein">
            <div className="register-container-img">
              <img src="/public/img/clarity_employee-line.png" alt="رمز التسجيل كمقدم خدمة" loading="lazy" />
            </div>
            <div className="register-container-title">
              <div className="register-container-title-p">
                <h2 className="register-container-title-1">سجل كمقدم خدمة</h2>
                <p className="register-container-title-2">
                  سجل حسب مهنتك معنا واكسب دخلًا إضافيًا
                </p>
              </div>
              <div className="register-container-title-link">
                <a
                  href="/worker/apply"
                  rel="noopener noreferrer"
                  aria-label="سجل الآن كمطعم أو متجر"
                  className="register-link"
                >
                  <i
                    className="fas fa-chevron-right"
                    style={{
                      fontSize: "0.8rem",
                      color: "#2D3633",
                      marginLeft: "20px",
                      backgroundColor: "#fa9d2b",
                      padding: "0.18rem",
                      borderRadius: "4px",
                    }}
                  ></i>
                  سجل الآن
                </a>
              </div>
            </div>
          </div>
        </div>
      </section>
    );
}

function GetApp() {
    return (
        <section className="getapp-section" aria-labelledby="getapp-title">
            <div className="getapp-section-container">
                <div className="getapp-section-title">
                    <h3 id="getapp-title">حمل التطبيق</h3>
                    <p>
                        احصل على كل ما تحتاجه من المطاعم والسوبر ماركت والمزيد مع الخدمات المميزة
                    </p>
                </div>
                <div className="getapp-section-links">
                    <a
                        href="https://www.apple.com/app-store/"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="تحميل تطبيق شلة من App Store"
                    >
                        <img src="/public/img/Badge1.webp" alt="تحميل من App Store" loading="lazy" />
                    </a>
                    <a
                        href="https://play.google.com/store"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="تحميل تطبيق شلة من Play Store"
                    >
                        <img src="/public/img/Badge3.webp" alt="تحميل من Play Store" loading="lazy" />
                    </a>
                    <a
                        href="https://appgallery.huawei.com/"
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label="تحميل تطبيق شلة من App Gallery"
                    >
                        <img src="/public/img/Badge3.webp" alt="تحميل من App Gallery" loading="lazy" />
                    </a>
                </div>
            </div>
        </section>
    );
}

function Footer() {
    return (
        <footer className="footer slideUp" aria-label="تذييل صفحة شلة">
            <div className="footer-container ">
                <div className="footer-logo-section">
                    <div className="footer-logo">
                        <div className="footer-logo-img">
                            <img src="/public/img/Shellalogo.png" alt="شعار شركة شلة" loading="lazy" />
                        </div>
                        <div className="footer-logo-title">
                            <p>
                                شلة منشأة سعودية مرخصة من قبل وزارة التجارة لممارسة النشاط التسويقي للغير وبيع التجزئة والجملة للأفراد والمنشآت بسجل تجاري رقم <span>1009128112</span> برأس مال 50 مليون ريال سعودي
                            </p>
                        </div>
                    </div>
                    <div className="footer-list-menu">
                        <h3>الشركة</h3>
                        <ul className="footer-list-item">
                            <li><a href="/about" rel="noopener noreferrer">عن شلة</a></li>
                            <li><a href="/careers" rel="noopener noreferrer">الوظائف</a></li>
                            <li><a href="/faq" rel="noopener noreferrer">أسئلة وأجوبة</a></li>
                            <li><a href="/sharia" rel="noopener noreferrer">الشريعة الإسلامية</a></li>
                        </ul>
                    </div>
                    <div className="footer-list-menu">
                        <h3>القانونية</h3>
                        <ul className="footer-list-item">
                            <li><a href="/terms-qayidah" rel="noopener noreferrer">شروط قيدها</a></li>
                            <li><a href="/privacy" rel="noopener noreferrer">سياسة الخصوصية</a></li>
                            <li><a href="/terms" rel="noopener noreferrer">الشروط والأحكام</a></li>
                            <li><a href="/report" rel="noopener noreferrer">الإبلاغ عن المخالفات</a></li>
                        </ul>
                    </div>
                    <div className="footer-list-menu">
                        <h3>التطبيق</h3>
                        <ul className="footer-list-item">
                            <li><a href="/join-delivery" rel="noopener noreferrer">الانضمام كعامل توصيل</a></li>
                            <li><a href="/join-merchant" rel="noopener noreferrer">الانضمام كشريك تاجر</a></li>
                            <li><a href="/join-service" rel="noopener noreferrer">الانضمام كمنفذ خدمة</a></li>
                            <li><a href="/join-investor" rel="noopener noreferrer">الانضمام كمستثمر معنا</a></li>
                        </ul>
                    </div>
                    <div className="footer-list-menu">
                        <h3>خدمة العملاء</h3>
                        <ul className="footer-list-item">
                            <li><a href="/testimonials" rel="noopener noreferrer">إقرارات العملاء</a></li>
                            <li><a href="/contact" rel="noopener noreferrer">تواصل معنا</a></li>
                        </ul>
                    </div>
                </div>

                <div className="footer-copyright">
                    <div className="copyright">
                        <div className="copy-right">
                            <span></span>
                            <span className="letter">C</span>
                        </div>
                        <p>ShellaKsa 2024</p>
                    </div>
                    <div className="footer-social">
                        <a href="https://twitter.com" target="_blank" rel="noopener noreferrer" aria-label="حساب شلة على تويتر">
                            <img src="/public/img/twitter.png" alt="تويتر" loading="lazy" />
                        </a>
                        <a href="https://instagram.com" target="_blank" rel="noopener noreferrer" aria-label="حساب شلة على إنستغرام">
                            <img src="/public/img/instagram.png" alt="إنستغرام" loading="lazy" />
                        </a>
                        <a href="https://linkedin.com" target="_blank" rel="noopener noreferrer" aria-label="حساب شلة على لينكدإن">
                            <img src="/public/img/linkedin.png" alt="لينكدإن" loading="lazy" />
                        </a>
                        <a href="https://facebook.com" target="_blank" rel="noopener noreferrer" aria-label="حساب شلة على فيسبوك">
                            <img src="/public/img/facebook.png" alt="فيسبوك" loading="lazy" />
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    );
}

function ScrollToTop() {
    const [isVisible, setIsVisible] = useState(false);

    useEffect(() => {
        const toggleVisibility = () => {
            if (window.scrollY > 200) {
                setIsVisible(true);
            } else {
                setIsVisible(false);
            }
        };

        window.addEventListener("scroll", toggleVisibility);
        return () => window.removeEventListener("scroll", toggleVisibility);
    }, []);

    const scrollToTop = () => {
        window.scrollTo({
            top: 0,
            behavior: "smooth",
        });
    };

    return (
        isVisible && (
            <button
                onClick={scrollToTop}
                style={{
                    position: "fixed",
                    bottom: "20px",
                    right: "20px",
                    backgroundColor: "#388e3c",
                    color: "white",
                    border: "none",
                    borderRadius: "50%",
                    padding: "13px",
                    boxShadow: "0 4px 6px rgba(0, 0, 0, 0.1)",
                    cursor: "pointer",
                    zIndex: 1000,
                    fontSize: "20px",
                    display: "flex",
                    alignItems: "center",
                    justifyContent: "center",
                    transition: "transform 0.2s ease-in-out",
                }}
                onMouseOver={(e) => (e.currentTarget.style.transform = "scale(1.1)")}
                onMouseOut={(e) => (e.currentTarget.style.transform = "scale(1)")}
            >
                <i className="fas fa-arrow-up"></i>
            </button>
        )
    );
}

const root = ReactDOM.createRoot(document.getElementById('root'));
root.render(<LandingPage />);
