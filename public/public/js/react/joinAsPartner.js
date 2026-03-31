const { useState, useEffect } = React;
const ReactDOM = window.ReactDOM;

const JoinAsPartner = () => {
    const [formData, setFormData] = useState({
        storeName: "",
        storeCategory: "",
        store_offers: "",
        city: "",
        branchCount: "",
        phone: "",
        fullName: "",
        idNumber: "",
        detailedAddress: "",
        additionalInfo: "",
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
            storeName: "",
            storeCategory: "",
            store_offers: "",
            city: "",
            branchCount: "",
            phone: "",
            fullName: "",
            idNumber: "",
            detailedAddress: "",
            additionalInfo: "",
        });
        setErrors({});
        setIsAgreed(false);
    };

    const [PhoneInputLoaded, setPhoneInputLoaded] = useState(false);

    useEffect(() => {
      const checkPhoneInput = setInterval(() => {
        if (window.PhoneInput) {
          clearInterval(checkPhoneInput);
          setPhoneInputLoaded(true);
        }
      }, 10000);

      return () => clearInterval(checkPhoneInput);
    }, []);


    const [phone, setPhone] = useState("");


    return (
        <section className="join-as-driver">
            <Header />
            <div className="join-as-driver-container">
                <div className="join-as-partner-content d-flex ratio ratio-16x9">
                    <div className="join-as-driver-hero"></div>
                </div>
                <div className="join-as-driver-main-content">
                    <div className="join-as-driver-form-title">
                        <h1>الانضمام كشريك تاجر</h1>
                        <p className="textsh"> إنضم الينا وزد مبيعاتك مع تحقيق اكبر استفادة من خدماتنا المميزة </p>
                    </div>
                    <div className="join-as-driver-form">
                        <form className="main-form" onSubmit={handleSubmit}>
                            <div className="main-form-description">
                                <p>معلومات المتجر</p>
                            </div>
                            <div className="form-fields">
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">اسم المتجر</label>
                                        <input type="text" name="storeName" value={formData.storeName} placeholder="ادخل اسم متجرك" onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">تصنيف المتجر</label>
                                        <input type="text" name="storeCategory" value={formData.storeCategory} placeholder="سوبر ماركت" onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">ماذا يقدمه متجرك؟</label>
                                        <input type="text" name="store_offers" value={formData.store_offers} placeholder="ما هي الخدمات التى تقدمها فى حال لم تجد تصنيف للمتجر" onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">المدينة</label>
                                        <input type="text" name="city" value={formData.city} placeholder="السعودية" onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>

                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">عدد الفروع</label>
                                        <input type="number" name="branchCount" value={formData.branchCount} placeholder="3" onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">رقم الهاتف </label>
                                        <input type="phone" name="branchCount" value={formData.phone} onChange={handleChange} className="w-full rounded-lg input-field" required />
                                        {/* <PhoneInput
                                            country={'eg'}
                                            inputStyle={{ width: "100%" }}
                                          /> */}
                                    </div>

                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">اسم المتجر بالانجليزية</label>
                                        <input type="text" name="fullName" value={formData.fullName} placeholder="moon market" onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">رقم الهوية الشخصية</label>
                                        <input type="text" name="idNumber" placeholder="EX: XXXX-XXXXXXXX-X" value={formData.idNumber} onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>

                                </div>

                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">العنوان التفصيلي</label>
                                        <input type="text" name="detailedAddress" placeholder="جدة , شارع 500 تفرع 2" value={formData.detailedAddress} onChange={handleChange} className="w-full rounded-lg input-field" required />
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
                                <h2 >فوائد الإنضمام كشريك تاجر في <span>شلة</span></h2>

                            </div>

                        </div>
                        <div className="container1">
                            <img src="/public/img/Shellalogo.png" alt="Logo" className="logo1" />
                            <div className="features">
                                <div className="feature">
                                    <img src="/public/img/icon1.png" alt="أيقونة" />
                                    <h3>أرباح أعلى وطلبات أكثر</h3>
                                    <p>ستحصل على عدد طلبات أكثر من خلال اشتراكك بمتاجر شلة</p>
                                </div>
                                <div className="feature">
                                    <img src="/public/img/icon2.png" alt="أيقونة" />
                                    <h3>خدمة الدفع المباشر</h3>
                                    <p>ستحصل على ثمن الطلب مباشرة عند تسليمه للكابتن التوصيل</p>
                                </div>
                                <div className="feature">
                                    <img src="/public/img/icon3.png" alt="أيقونة" />
                                    <h3>توسيع نقاط البيع</h3>
                                    <p>ستتمكن من توصيل منتجاتك إلى جميع أنحاء المملكة</p>
                                </div>
                                <div className="feature">
                                    <img src="/public/img/icon4.png" alt="أيقونة" />
                                    <h3>رسوم منخفضة</h3>
                                    <p>سوف يتم تحصيل رسوم مخفضة على كل طلب من التطبيق</p>
                                </div>
                                <div className="feature">
                                    <img src="/public/img/icon5.png" alt="أيقونة" />
                                    <h3>إحصائيات البيع</h3>
                                    <p>يمكنك رؤية الإحصائيات اليومية والشهرية لمتابعة أداء مبيعاتك</p>
                                </div>
                                <div className="feature">
                                    <img src="/public/img/icon6.png" alt="أيقونة" />
                                    <h3>ابدأ في عملك</h3>
                                    <p>يمكنك إدارة كل شيء من التطبيق بسهولة</p>
                                </div>
                                <div className="feature">
                                    <img src="/public/img/icon7.png" alt="أيقونة" />
                                    <h3>لا قلق بعد اليوم</h3>
                                    <p>طلباتك في أيدٍ أمينة مع كباتن شلة</p>
                                </div>
                                <div className="feature">
                                    <img src="/public/img/icon8.png" alt="أيقونة" />
                                    <h3>خاصية التنبيه بالطلبات الجديدة</h3>
                                    <p>ستحصل على إشعارات عند توفر طلبات جديدة</p>
                                </div>
                            </div>

                        </div>
                        <div className="contai">
                            <div className="subscription">
                                <h2>اشترك في قائمتنا البريدية</h2>
                                <p>هل ترغب في تلقي اخر الاخبار والمعلومات عن تطبيق شلة
                                    ادخل بريدك الالكتروني هنا لنصل إليك</p>
                                <div className="d-flex m-0 w-100">
                                    <button className="subbutton my-auto">اشترك</button>
                                    <input type="email" name="email" value={formData.email}  placeholder="ex@example.com" className="w-100 rounded-lg input-field my-auto" required />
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
root.render(<JoinAsPartner />);
