const { useState, useEffect } = React;
const ReactDOM = window.ReactDOM;

const JoinAsInvestor = () => {
    const [formData, setFormData] = useState({
        firstName: "",
        lastName: "",
        email: "",
        nationality: "",
        amount: "",
        aboutme: ""
    });

    const [isAgreed, setIsAgreed] = useState(false);
    const [errors, setErrors] = useState({});

    const handleChange = (e) => {
        const { name, value } = e.target;
        setFormData((prevData) => ({ ...prevData, [name]: value }));
    };

    const validateForm = () => {
        let isValid = true;
        let newErrors = {};

        if (!formData.storeName) {
            newErrors.storeName = "يرجى إدخال اسم المتجر";
            isValid = false;
        }
        if (!formData.city) {
            newErrors.city = "يرجى إدخال المدينة";
            isValid = false;
        }
        setErrors(newErrors);
        return isValid;
    };

    const handleSubmit = (e) => {
        e.preventDefault();

        if (!isAgreed) {
            alert('يرجى الموافقة على الشروط والأحكام!');
            return;
        }

        if (validateForm()) {
            console.log('Form submitted:', formData);
            alert('تم إرسال النموذج بنجاح!');
            handleReset();
        }
    };

    const handleReset = () => {
        setFormData({
            firstName: "",
            lastName: "",
            email: "",
            nationality: "",
            amount: "",
            aboutme: ""
        });
        setErrors({});
        setIsAgreed(false);
    };
    return (
        <section className="join-as-driver">
            <Header />
            <div className="join-as-driver-container">
                <div className="join-as-inv-content">
                    <div className="join-as-driver-hero"></div>
                </div>
                <div className="join-as-driver-main-content">
                    <div className="join-as-driver-form-title">
                        <h1>الإنضمام كمستثمر في <span>شلة</span> </h1>
                        <p className="textsh"> سنستحوذ على كلّ السوق وسيرغب الجميع باستخدام منتجنا</p>
                    </div>
                    <div className="join-as-driver-form">
                        <form className="main-form" onSubmit={handleSubmit}>
                            <div className="main-form-description">
                                <p>معلومات المستثمر</p>
                            </div>
                            <div className="form-fields">
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700"> الاسم الاول</label>
                                        <input type="text" name="firstName" value={formData.firstName} placeholder="الرجاء ادخال الاسم الاول" onChange={handleChange} className="w-full p-2 border rounded-lg" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700"> الاسم الاخير</label>
                                        <input type="text" name="lastName" value={formData.lastName} placeholder="الرجاء ادخال الاسم الاخير" onChange={handleChange} className="w-full p-2 border rounded-lg" required />
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">البريد الالكتروني</label>
                                        <input type="email" name="email" value={formData.email} placeholder="example@example,com" onChange={handleChange} className="w-full p-2 border rounded-lg" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">مدينة الاقامة</label>
                                        <input type="text" name="city" value={formData.city} placeholder="السعودية" onChange={handleChange} className="w-full p-2 border rounded-lg" required />
                                    </div>

                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">رقم الهاتف </label>
                                        <input type="phone" name="phone" value={formData.phone} onChange={handleChange} className="w-full p-2 border rounded-lg" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">الجنسية</label>
                                        <input type="text" name="nationality" value={formData.nationality} placeholder="السعودية" onChange={handleChange} className="w-full p-2 border rounded-lg" required />
                                    </div>


                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">نبذة عن خلفيتك العلمية وخبراتك </label>
                                        <textarea
                                            name="aboutme"
                                            value={formData.aboutme}
                                            onChange={handleChange}
                                            className="custom-textarea"
                                            required
                                        />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">المبلغ المراد الاستثمار فيه</label>
                                        <input type="number" name="amount" value={formData.amount} onChange={handleChange} placeholder="10000SAR" className="w-full p-2 border rounded-lg" required />

                                    </div>

                                </div>


                                <div className="extra-info">
                                    <h3>معلومات اضافية</h3>
                                </div>
                                <div>
                                    <div className="form-agreement">
                                        <input type="checkbox" id="terms" name="terms" checked={isAgreed} onChange={(e) => setIsAgreed(e.target.checked)} />
                                        <label htmlFor="terms"> الموافقة على جميع <span>الشروط والأحكام</span></label>
                                    </div>
                                    <div className="form-actions">
                                        <button type="reset" className="btn btn-reset" onClick={handleReset}>إعادة ضيط </button>
                                        <button type="submit" className="btn btn-submit" disabled={!isAgreed}>ارسال</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <div className="driver-benefits">
                            <div className="benefits-title">
                                <h2 >فوائد الدخول باستثمار تجاري</h2>
                                <img src="/public/img/investment.png" className="imageinvestment" />
                            </div>
                            <div className="benefits-list">
                                <div className="benefit-item right">
                                    <img src="/public/img/earnings.png" alt="Always Connected" loading='lazy' />
                                    <div className='benefit-item-description'>
                                        <h3>ارباح سنوية مدروسة</h3>
                                        <p>قم بزيادة راس مالك عن طريق الاستثمار في شركتنا واحصل على مبالغ سنوية مجزية</p>
                                    </div>
                                </div>
                                <div className="benefit-item left">
                                    <img src="/public/img/Returning.png" alt="Competitive Rates" loading='lazy' />
                                    <div className='benefit-item-description'>
                                        <h3>تحقيق عائد طويل الاجل خلال الاستثمار</h3>
                                        <p>سوف تحصل على عائد طويل الاجل لطالما بقيت من المستثمرين معنا في شلة</p>
                                    </div>
                                </div>
                            </div>
                        </div>

                    </div>
                </div>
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
            <div className="footer-container">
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
                            <li><a href="/join-as-driver" rel="noopener noreferrer">الانضمام كعامل توصيل</a></li>
                            <li><a href="/join-as-partner" rel="noopener noreferrer">الانضمام كشريك تاجر</a></li>
                            <li><a href="/join-as-kaidha-service" rel="noopener noreferrer">الانضمام كمنفذ خدمة</a></li>
                            <li><a href="/join-as-investor" rel="noopener noreferrer">الانضمام كمستثمر معنا</a></li>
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
root.render(<JoinAsInvestor />);
