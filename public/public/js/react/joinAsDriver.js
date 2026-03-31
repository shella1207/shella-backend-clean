const { useState, useEffect } = React;
const ReactDOM = window.ReactDOM;

const JoinAsAdriver = () => {
    // State for form inputs
    const [formData, setFormData] = useState({
        firstName: '',
        familyName: '',
        email: '',
        driverType: '',
        area: '',
        vehicleType: '',
        idType: '',
        idNumber: '',
    });

    // State for validation errors
    const [errors, setErrors] = useState({
        firstName: '',
        familyName: '',
        email: '',
        driverType: '',
        area: '',
        vehicleType: '',
        idType: '',
        idNumber: '',
    });

    // State for image preview and agreement
    const [imagePreview, setImagePreview] = useState(null);
    const [isAgreed, setIsAgreed] = useState(false);

    // Handle input changes
    const handleChange = (e) => {
        const { name, value } = e.target;
        console.log(`Updating ${name} to ${value}`); // Debugging
        setFormData((prevData) => ({ ...prevData, [name]: value }));
        // Clear error for this field when the user starts typing
        setErrors((prevErrors) => ({ ...prevErrors, [name]: '' }));
    };

    // Handle file upload and preview
    const handleImageUpload = (e) => {
        const file = e.target.files[0];
        if (file) {
            const reader = new FileReader();
            reader.onloadend = () => {
                setImagePreview(reader.result);
            };
            reader.readAsDataURL(file);
        }
    };

    // Validate form fields
    const validateForm = () => {
        const newErrors = {};
        let isValid = true;

        //check fields
        Object.keys(formData).forEach((key) => {
            if (!formData[key]) {
                newErrors[key] = 'هذا الحقل مطلوب';
                isValid = false;
            }
        });
        // Additional validation for specific fields
        if (formData.email && !/\S+@\S+\.\S+/.test(formData.email)) {
            newErrors.email = 'البريد الإلكتروني غير صالح';
            isValid = false;
        }

        setErrors(newErrors);
        return isValid;
    };

    // Handle form submission
    const handleSubmit = (e) => {
        e.preventDefault();

        // Validate form
        const isValid = validateForm();

        if (!isAgreed) {
            alert('يرجى الموافقة على الشروط والأحكام!');
            return;
        }

        if (isValid) {
            console.log('Form submitted:', formData);
            alert('تم إرسال النموزج بنجاح!');
            // Reset form after successful submission
            handleReset();
        }
    };

    // Handle reset
    const handleReset = () => {
        setFormData({
            firstName: '',
            familyName: '',
            email: '',
            driverType: '',
            area: '',
            vehicleType: '',
            idType: '',
            idNumber: '',
        });
        setErrors({
            firstName: '',
            familyName: '',
            email: '',
            driverType: '',
            area: '',
            vehicleType: '',
            idType: '',
            idNumber: '',
        });
        setImagePreview(null);
        setIsAgreed(false);
    };
    return (
        <section className="join-as-driver">
            <Header />
            <div className="join-as-driver-container">
                <div className="join-as-driver-content">
                    <div className="join-as-driver-hero"></div>
                </div>
                <div className="join-as-driver-main-content">
                    <div className="join-as-driver-form-title">
                        <h1>الانضمام كعامل توصيل </h1>
                    </div>
                    <div className="join-as-driver-form">
                        <form className="main-form" onSubmit={handleSubmit}>
                            <div className="main-form-description">
                                <p>معلومات  عامل التوصيل </p>
                            </div>
                            <div className="form-fields">
                                <div className="field-group">
                                    <div className="field-group-items">
                                        <div className="field-group-name">
                                            <label>الاسم الأول </label>
                                            <input type="text" className={errors.firstName ? 'error-border' : ''} name="firstName" value={formData.firstName} onChange={handleChange} placeholder="احمد" required />
                                            {errors.firstName && <span className="error">{errors.firstName}</span>}
                                        </div>
                                        <div className="field-group-family">
                                            <label>اسم العائلة </label>
                                            <input type="text" className={errors.familyName ? 'error-border' : ''} name="familyName" placeholder="خلف" value={formData.familyName} onChange={handleChange} required />
                                            {errors.familyName && <span className="error">{errors.familyName}</span>}
                                        </div>
                                    </div>
                                    <div className="field-group-items">
                                        <div className="field-group-email">
                                            <label>البريد الالكتروني </label>
                                            <input type="email" className={errors.email ? 'error-border' : ''} name="email" placeholder="ex@example.com" value={formData.email} onChange={handleChange} required />
                                            {errors.email && <span className="error">{errors.email}</span>}
                                        </div>
                                        <div className="field-group-driver">
                                            <label>نوع مندوب التوصيل </label>
                                            <div className="select-warpper">
                                                <select className={`field-group-driver-type ${errors.driverType ? 'error-border' : ''}`} name="driverType" value={formData.driverType} onChange={handleChange} required>
                                                    <option value="independent" defaultValue={""}>مستقل</option>
                                                    <option value="independent">مستقل</option>
                                                    <option value="partner">شريك</option>
                                                    <option value="employee">تاجر</option>
                                                </select>
                                            </div>
                                            {errors.driverType && <span className="error">{errors.driverType}</span>}
                                        </div>
                                    </div>
                                    <div className="field-group-items">
                                        <div className="field-group-erea">
                                            <label>المنطقة </label>
                                            <input type="text" className={errors.area ? 'error-border' : ''} name="area" placeholder="جدة" value={formData.area} onChange={handleChange} required />
                                            {errors.area && <span className="error">{errors.area}</span>}
                                        </div>
                                        <div className="field-group-car">
                                            <label>نوع المركبة </label>
                                            <div className="select-warpper">
                                                <select className={`field-group-vehicle-type ${errors.vehicleType ? 'error-border' : ''}`} name="vehicleType" value={formData.vehicleType} onChange={handleChange} required>
                                                    <option value="motorcycle" defaultValue={""}>دراجة نارية</option>
                                                    <option value="motorcycle">دراجة نارية</option>
                                                    <option value="bicycle">دراجة هوائية</option>
                                                    <option value="car">سيارة</option>
                                                </select>
                                            </div>
                                            {errors.vehicleType && <span className="error">{errors.vehicleType}</span>}
                                        </div>
                                    </div>
                                    <div className="field-group-items">
                                        <div className="field-group-id">
                                            <label>نوع الهوية </label>
                                            <div className="select-warpper">
                                                <select className={`field-group-id-type ${errors.idType ? 'error-border' : ''}`} name="idType" value={formData.idType} onChange={handleChange} required>
                                                    <option value="passport" defaultValue={""}>جواز سفر</option>
                                                    <option value="passport" >جواز سفر</option>
                                                    <option value="idCard">بطاقة شخصية</option>
                                                    <option value="license">رخصة القيادة</option>
                                                    <option value="residence">إقامة</option>
                                                </select>
                                            </div>
                                            {errors.idType && <span className="error">{errors.idType}</span>}
                                        </div>

                                        <div className="field-group-id-num">
                                            <label>رقم الهوية الشخصية </label>
                                            <input type="text" name="idNumber" placeholder="EX: xxxxx-xxxxxxxx-x" value={formData.idNumber} onChange={handleChange} className={errors.idNumber ? 'error-border' : ''} required />
                                            {errors.idNumber && <span className="error">{errors.idNumber}</span>}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div className="form-upload">
                                {imagePreview && <img id="imagePreview" src={imagePreview} alt="Preview" />}
                                <img id="imagePreview" src="/public/img/uploadImg.png" alt="Preview" />
                                <input type="file" id="imageUpload" name="imageUpload" accept="image/*" onChange={handleImageUpload} />
                                <label htmlFor="imageUpload">تحميل صورة الهوية الشخصية</label>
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
                        </form>
                        <div className="driver-benefits">
                            <div className="benefits-title">
                                <h2>فوائد الإنضمام كعامل توصيل في <span>شلة</span></h2>
                            </div>
                            <div className="benefits-list">
                                <div className="benefit-item right">
                                    <img src="/public/img/deliveryman.webp" alt="Always Connected" loading='lazy' />
                                    <div className='benefit-item-description'>
                                        <h3>متصل في اي وقت </h3>
                                        <p>التمتع بحرية العمل في الاوقات الملائمة لك كما سوف تتمكن من عملك ومسؤولياتك الاخرى </p>
                                    </div>
                                </div>
                                <div className="benefit-item left">
                                    <img src="/public/img/bickedriver.webp" alt="Competitive Rates" loading='lazy' />
                                    <div className='benefit-item-description'>
                                        <h3>استمتع برسوم خدمة تنافسية</h3>
                                        <p>استمتع برسوم توصيل تنافسية عند توصيل كل طلب واختر الطلبات القريبة منك</p>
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
    )
}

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
root.render(<JoinAsAdriver />);
