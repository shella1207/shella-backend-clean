// Check if the library is loaded
if (!window.googleMapsReact) {
    console.error('Google Maps React library not loaded. Check CDN URL or global variable.');
}

// Destructure components with fallback
const { GoogleMap, useJsApiLoader, Marker } = window.googleMapsReact || {
    GoogleMap: () => null,
    useJsApiLoader: () => ({ isLoaded: false }),
    Marker: () => null
};

const { useState, useEffect } = React;
const ReactDOM = window.ReactDOM;

const JoinAsKaidhaService = () => {
    const { isLoaded } = useJsApiLoader({
        id: 'google-map-script',
        googleMapsApiKey: "{{ env('GOOGLE_MAPS_API_KEY') }}" // Use Laravel env variable
    });

    const [selectedLocation, setSelectedLocation] = useState(null);
    const [selectedHomeLocation, setSelectedHomeLocation] = useState(null);
    const [formData, setFormData] = useState({
        firstName: "",
        fatherName: "",
        grandFatherName: "",
        lastName: "",
        birthDate: "",
        nationality: "",
        maritalStatus: "",
        familyMembers: "",
        idType: "",
        idNumber: "",
        idExpiry: "",
        phoneNumber: "",
        whatsappNumber: "",
        email: "",
        city: "",
        district: "",
        homeType: "",
        homeOwnership: "",
        fullAddress: "",
        driverType: "",
        homeLocation: "",
        workLocation: "",
        area: "",
        vehicleType: "",
        companyName: "",
        jobTitle: "",
        yearsOfExperience: "",
        totalSalary: ""
    });

    const [imagePreview, setImagePreview] = useState(null);
    const [isAgreed, setIsAgreed] = useState(false);
    const [errors, setErrors] = useState({});

    const handleHomeMapClick = (event) => {
        if (!event.latLng) return;
        const newLocation = {
            lat: event.latLng.lat(),
            lng: event.latLng.lng()
        };
        setSelectedHomeLocation(newLocation);
        setFormData(prev => ({
            ...prev,
            homeLocation: `${newLocation.lat}, ${newLocation.lng}`
        }));
    };

    const handleMapClick = (event) => {
        if (!event.latLng) return;
        const newLocation = {
            lat: event.latLng.lat(),
            lng: event.latLng.lng()
        };
        setSelectedLocation(newLocation);
        setFormData(prev => ({
            ...prev,
            workLocation: `${newLocation.lat}, ${newLocation.lng}`
        }));
    };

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

    const handleChange = (e) => {
        const { name, value } = e.target;
        setFormData((prevData) => ({ ...prevData, [name]: value }));
    };

    const validateForm = () => {
        let isValid = true;
        let newErrors = {};

        if (!formData.firstName) {
            newErrors.firstName = "يرجى إدخال الاسم الأول";
            isValid = false;
        }
        if (!formData.lastName) {
            newErrors.lastName = "يرجى إدخال اسم العائلة";
            isValid = false;
        }
        if (!formData.email) {
            newErrors.email = "يرجى إدخال البريد الإلكتروني";
            isValid = false;
        }
        if (!formData.area) {
            newErrors.area = "يرجى إدخال المنطقة";
            isValid = false;
        }
        if (!formData.driverType) {
            newErrors.driverType = "يرجى اختيار نوع العمل";
            isValid = false;
        }
        if (!formData.vehicleType) {
            newErrors.vehicleType = "يرجى اختيار نوع المركبة";
            isValid = false;
        }
        if (!formData.idType) {
            newErrors.idType = "يرجى اختيار نوع الهوية";
            isValid = false;
        }
        if (!formData.idNumber) {
            newErrors.idNumber = "يرجى إدخال رقم الهوية";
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
            const formDataToSend = new FormData();
            Object.keys(formData).forEach(key => {
                formDataToSend.append(key, formData[key]);
            });
            const fileInput = document.querySelector('input[type="file"]');
            if (fileInput && fileInput.files[0]) {
                formDataToSend.append('idImage', fileInput.files[0]);
            }

            fetch('/api/join-kaidha-service', {
                method: 'POST',
                headers: {
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
                },
                body: formDataToSend
            })
                .then(response => response.json())
                .then(data => {
                    alert('تم إرسال النموذج بنجاح!');
                    handleReset();
                })
                .catch(error => {
                    console.error('Error:', error);
                    alert('حدث خطأ أثناء إرسال النموذج.');
                });
        }
    };

    const handleReset = () => {
        setFormData({
            firstName: "",
            fatherName: "",
            grandFatherName: "",
            lastName: "",
            birthDate: "",
            nationality: "",
            maritalStatus: "",
            familyMembers: "",
            idType: "",
            idNumber: "",
            idExpiry: "",
            phoneNumber: "",
            whatsappNumber: "",
            email: "",
            city: "",
            district: "",
            homeType: "",
            homeOwnership: "",
            fullAddress: "",
            driverType: "",
            area: "",
            vehicleType: "",
            companyName: "",
            jobTitle: "",
            yearsOfExperience: "",
            totalSalary: ""
        });
        setErrors({});
        setImagePreview(null);
        setIsAgreed(false);
    };

    // Header, GetApp, Footer, ScrollToTop components remain the same
    const Header = () => {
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
    };

    const GetApp = () => {
        return (
            <section className="getapp-section" aria-labelledby="getapp-title">
                <div className="getapp-section-container">
                    <div className="getapp-section-title">
                        <h3 id="getapp-title">حمل التطبيق</h3>
                        <p>احصل على كل ما تحتاجه من المطاعم والسوبر ماركت والمزيد مع الخدمات المميزة</p>
                    </div>
                    <div className="getapp-section-links">
                        <a href="https://www.apple.com/app-store/" target="_blank" rel="noopener noreferrer">
                            <img src="/public/img/Badge1.webp" alt="تحميل من App Store" loading="lazy" />
                        </a>
                        <a href="https://play.google.com/store" target="_blank" rel="noopener noreferrer">
                            <img src="/public/img/Badge3.webp" alt="تحميل من Play Store" loading="lazy" />
                        </a>
                        <a href="https://appgallery.huawei.com/" target="_blank" rel="noopener noreferrer">
                            <img src="/public/img/Badge3.webp" alt="تحميل من App Gallery" loading="lazy" />
                        </a>
                    </div>
                </div>
            </section>
        );
    };

    const Footer = () => {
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
                                <li><a href="/about">عن شلة</a></li>
                                <li><a href="/careers">الوظائف</a></li>
                                <li><a href="/faq">أسئلة وأجوبة</a></li>
                                <li><a href="/sharia">الشريعة الإسلامية</a></li>
                            </ul>
                        </div>
                        <div className="footer-list-menu">
                            <h3>القانونية</h3>
                            <ul className="footer-list-item">
                                <li><a href="/terms-qayidah">شروط قيدها</a></li>
                                <li><a href="/privacy">سياسة الخصوصية</a></li>
                                <li><a href="/terms">الشروط والأحكام</a></li>
                                <li><a href="/report">الإبلاغ عن المخالفات</a></li>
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
                                <li><a href="/testimonials">إقرارات العملاء</a></li>
                                <li><a href="/contact">تواصل معنا</a></li>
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
                            <a href="https://twitter.com" target="_blank" rel="noopener noreferrer">
                                <img src="/public/img/twitter.png" alt="تويتر" loading="lazy" />
                            </a>
                            <a href="https://instagram.com" target="_blank" rel="noopener noreferrer">
                                <img src="/public/img/instagram.png" alt="إنستغرام" loading="lazy" />
                            </a>
                            <a href="https://linkedin.com" target="_blank" rel="noopener noreferrer">
                                <img src="/public/img/linkedin.png" alt="لينكدإن" loading="lazy" />
                            </a>
                            <a href="https://facebook.com" target="_blank" rel="noopener noreferrer">
                                <img src="/public/img/facebook.png" alt="فيسبوك" loading="lazy" />
                            </a>
                        </div>
                    </div>
                </div>
            </footer>
        );
    };

    const ScrollToTop = () => {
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
    };

    return (
        <section className="join-as-driver">
            <Header />
            <div className="join-as-driver-container">
                <p className="textkaidha">
                    تُقدّم خدمة "<span>قيدها</span>" منصةً مبتكرةً تُعيد تعريف مفهوم التمويل الاستهلاكي، حيث تُتيح للمستخدمين مرونةً غير مسبوقة في سداد قيمة مشترياتهم من المواد الغذائية والاستهلاكية. تعتمد "<span>قيدها</span>" على مبدأ "اشتر الآن، ادفع مع الراتب"، مما يُمكّن الأفراد من تلبية احتياجاتهم الأساسية دون القلق بشأن توافر السيولة النقدية في وقت الشراء.
                </p>
                <div className="join-as-driver-main-content">
                    <div className="join-as-driver-form1">
                        <div className="styleform">
                            <div className="main-form-description1">
                                <p>المعلومات الشخصية</p>
                            </div>
                            <form className="form-grid" onSubmit={handleSubmit}>
                                <div className="input-group">
                                    <label>الاسم الأول</label>
                                    <input type="text" name="firstName" value={formData.firstName} onChange={handleChange} />
                                    {errors.firstName && <span className="error">{errors.firstName}</span>}
                                </div>
                                <div className="input-group">
                                    <label>اسم الأب</label>
                                    <input type="text" name="fatherName" value={formData.fatherName} onChange={handleChange} />
                                </div>
                                <div className="input-group">
                                    <label>اسم الجد</label>
                                    <input type="text" name="grandFatherName" value={formData.grandFatherName} onChange={handleChange} />
                                </div>
                                <div className="input-group">
                                    <label>اسم العائلة</label>
                                    <input type="text" name="lastName" value={formData.lastName} onChange={handleChange} />
                                    {errors.lastName && <span className="error">{errors.lastName}</span>}
                                </div>
                                <div className="input-group">
                                    <label>تاريخ الميلاد</label>
                                    <input type="date" name="birthDate" value={formData.birthDate} onChange={handleChange} />
                                </div>
                                <div className="input-group">
                                    <label>الجنسية</label>
                                    <select name="nationality" value={formData.nationality} onChange={handleChange}>
                                        <option value="سعودي">سعودي</option>
                                        <option value="غير سعودي">غير سعودي</option>
                                    </select>
                                </div>
                                <div className="input-group">
                                    <label>الحالة الاجتماعية</label>
                                    <select name="maritalStatus" value={formData.maritalStatus} onChange={handleChange}>
                                        <option value="متزوج">متزوج</option>
                                        <option value="أعزب">أعزب</option>
                                    </select>
                                </div>
                                <div className="input-group">
                                    <label>عدد أفراد الأسرة</label>
                                    <input type="number" name="familyMembers" value={formData.familyMembers} onChange={handleChange} />
                                </div>
                                <div className="input-group">
                                    <label>نوع الهوية</label>
                                    <select name="idType" value={formData.idType} onChange={handleChange}>
                                        <option value="بطاقة هوية">بطاقة هوية</option>
                                        <option value="إقامة">إقامة</option>
                                    </select>
                                    {errors.idType && <span className="error">{errors.idType}</span>}
                                </div>
                                <div className="input-group">
                                    <label>رقم الهوية</label>
                                    <input type="text" name="idNumber" value={formData.idNumber} onChange={handleChange} />
                                    {errors.idNumber && <span className="error">{errors.idNumber}</span>}
                                </div>
                                <div className="input-group">
                                    <label>تاريخ الانتهاء</label>
                                    <input type="date" name="idExpiry" value={formData.idExpiry} onChange={handleChange} />
                                </div>
                                <div className="input-group">
                                    <label>رقم الجوال</label>
                                    <input type="text" name="phoneNumber" value={formData.phoneNumber} onChange={handleChange} />
                                </div>
                                <div className="input-group">
                                    <label>رقم الواتساب</label>
                                    <input type="text" name="whatsappNumber" value={formData.whatsappNumber} onChange={handleChange} />
                                </div>
                                <div className="input-group col-span-2">
                                    <label>بريدك الإلكتروني</label>
                                    <input type="email" name="email" value={formData.email} onChange={handleChange} />
                                    {errors.email && <span className="error">{errors.email}</span>}
                                </div>
                                <div className="input-group">
                                    <label>المدينة</label>
                                    <input type="text" name="city" value={formData.city} onChange={handleChange} />
                                </div>
                                <div className="input-group">
                                    <label>الحي</label>
                                    <input type="text" name="district" value={formData.district} onChange={handleChange} />
                                </div>
                                <div className="input-group">
                                    <label>نوع المنزل</label>
                                    <select name="homeType" value={formData.homeType} onChange={handleChange}>
                                        <option value="شقة">شقة</option>
                                        <option value="فيلا">فيلا</option>
                                    </select>
                                </div>
                                <div className="input-group">
                                    <label>طبيعة المنزل</label>
                                    <select name="homeOwnership" value={formData.homeOwnership} onChange={handleChange}>
                                        <option value="أجار">أجار</option>
                                        <option value="ملك">ملك</option>
                                    </select>
                                </div>
                                <div className="input-group full-width">
                                    <label>عنوان السكن التفصيلي</label>
                                    <input type="text" name="fullAddress" placeholder="جدة , شارع 500 تفرع 2" value={formData.fullAddress} onChange={handleChange} />
                                </div>
                                <div className="input-group full-width">
                                    <label>حدد موقع السكن</label>
                                    <input
                                        type="text"
                                        name="homeLocation"
                                        placeholder="saudi arabia gcc656 mmt 11m"
                                        value={formData.homeLocation || ''}
                                        readOnly
                                        className="location-input"
                                    />
                                    {isLoaded ? (
                                        <GoogleMap
                                            mapContainerStyle={{
                                                width: '100%',
                                                height: '400px',
                                                marginTop: '10px',
                                                borderRadius: '8px'
                                            }}
                                            center={selectedHomeLocation || { lat: 24.7136, lng: 46.6753 }}
                                            zoom={12}
                                            onClick={handleHomeMapClick}
                                        >
                                            {selectedHomeLocation && (
                                                <Marker
                                                    position={selectedHomeLocation}
                                                    label="🏠"
                                                />
                                            )}
                                        </GoogleMap>
                                    ) : (
                                        <p>جارٍ تحميل الخريطة...</p>
                                    )}
                                </div>
                                <div className="input-group full-width">
                                    <div className="main-form-description1">
                                        <p>معلومات العمل</p>
                                    </div>
                                </div>
                                <div className="input-group">
                                    <label htmlFor="companyName">اسم الشركة <span>*</span></label>
                                    <input type="text" id="companyName" name="companyName" value={formData.companyName} onChange={handleChange} required />
                                </div>
                                <div className="input-group">
                                    <label htmlFor="jobTitle">المسمى الوظيفي <span>*</span></label>
                                    <input type="text" id="jobTitle" name="jobTitle" value={formData.jobTitle} onChange={handleChange} required />
                                </div>
                                <div className="input-group">
                                    <label htmlFor="yearsOfExperience">عدد سنين العمل <span>*</span></label>
                                    <input type="number" id="yearsOfExperience" name="yearsOfExperience" value={formData.yearsOfExperience} onChange={handleChange} required />
                                </div>
                                <div className="input-group">
                                    <label htmlFor="totalSalary">إجمالي الراتب <span>*</span></label>
                                    <input type="number" id="totalSalary" name="totalSalary" value={formData.totalSalary} onChange={handleChange} required />
                                </div>
                                <div className="input-group full-width">
                                    <label>العنوان التفصيلي للعمل <span>*</span></label>
                                    <input type="text" name="workAddress" placeholder="جدة , شارع 500 تفرع 2" value={formData.workAddress} onChange={handleChange} />
                                </div>
                                {isLoaded && (
                                    <div className="input-group full-width" style={{ marginTop: '20px' }}>
                                        <label>حدد موقع العمل</label>
                                        <input
                                            type="text"
                                            name="workLocation"
                                            placeholder="saudi arabia gcc656 mmt 11m"
                                            value={formData.workLocation || ''}
                                            readOnly
                                            style={{ marginTop: '10px' }}
                                        />
                                        <GoogleMap
                                            mapContainerStyle={{
                                                width: '100%',
                                                height: '400px',
                                                marginTop: '10px',
                                                borderRadius: '8px'
                                            }}
                                            center={selectedLocation || { lat: 24.7136, lng: 46.6753 }}
                                            zoom={12}
                                            onClick={handleMapClick}
                                        >
                                            {selectedLocation && <Marker position={selectedLocation} />}
                                        </GoogleMap>
                                    </div>
                                )}
                                <div className="input-group full-width">
                                    <label>هل لديك أقساط؟</label>
                                </div>
                                <div className="input-group full-width">
                                    <label>صورة الهوية</label>
                                    <input type="file" onChange={handleImageUpload} accept="image/*" />
                                    {imagePreview && <img src={imagePreview} alt="Preview" style={{ maxWidth: '200px', marginTop: '10px' }} />}
                                </div>
                                <div className="input-group full-width">
                                    <label>
                                        <input
                                            type="checkbox"
                                            checked={isAgreed}
                                            onChange={(e) => setIsAgreed(e.target.checked)}
                                        />
                                        أوافق على الشروط والأحكام
                                    </label>
                                </div>
                                <div className="form-actions full-width">
                                    <button type="button" className="btn btn-reset" onClick={handleReset}>إعادة تعيين</button>
                                    <button type="submit" className="btn btn-submit" disabled={!isAgreed}>إرسال</button>
                                </div>
                            </form>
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

const root = ReactDOM.createRoot(document.getElementById('root'));
root.render(<JoinAsKaidhaService />);
