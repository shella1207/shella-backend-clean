import {React , useState , useEffect} from 'react';
import Header from '../Utitlities/Header.js'
import Footer from '../Utitlities/Footer.js'
import GetApp from '../Utitlities/GetApp.js';
import ScrollToTop from '../Utitlities/ScrollToTop.js';
import PhoneInput from '../CustomComponents/PhoneInput.js'
import MySlider from '../Utitlities/MySlider.js';
import { useTranslation } from 'react-i18next';
import { useLocation } from 'react-router-dom';

const JoinAsWorker = ({data}) => {
    const { t } = useTranslation(['common']);

    const location = useLocation()
    const [lang, setLang] = useState((new URLSearchParams(location.search)).get('lang')??'ar')

    useEffect(()=>{
        const lan = (new URLSearchParams(location.search)).get('lang')
        if(lan)setLang(lan)
    },[location.search])

        useEffect(()=>{
            document.getElementsByTagName('html')[0].style.direction = lang =='ar' ? 'rtl' :'ltr';
            document.getElementsByTagName('title')[0].innerHTML = lang == 'ar' ? 'التسجيل مقدم خدمة': 'join as worker'
        },[lang])

    const [formData, setFormData] = useState({
        firstName: "",
        lastName: "",
        email: "",
        driverType: "",
        area: "",
        vehicleType: "",
        idType: "",
        idNumber: ""
    });
    const [imagePreview, setImagePreview] = useState(null);
    const [isAgreed, setIsAgreed] = useState(false);
    const [errors, setErrors] = useState({});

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
            newErrors.firstName = t('first_name_required');
            isValid = false;
        }
        if (!formData.lastName) {
            newErrors.lastName = t('last_name_required');
            isValid = false;
        }
        if (!formData.email) {
            newErrors.email = t('email_required');
            isValid = false;
        }
        if (!formData.area) {
            newErrors.area = t('area_required');
            isValid = false;
        }
        if (!formData.driverType) {
            newErrors.driverType = t('work_type_required');
            isValid = false;
        }
        if (!formData.vehicleType) {
            newErrors.vehicleType = t('vehicle_type_required');
            isValid = false;
        }
        if (!formData.idType) {
            newErrors.idType = t('id_type_required');
            isValid = false;
        }
        if (!formData.idNumber) {
            newErrors.idNumber = t('id_number_required');
            isValid = false;
        }

        setErrors(newErrors);
        return isValid;
    };

    const handleSubmit = (e) => {
        e.preventDefault();

        if (!isAgreed) {
            alert(t('agree_terms_alert'));
            return;
        }

        if (validateForm()) {
            console.log('Form submitted:', formData);
            alert(t('form_submitted'));
            handleReset();
        }
    };

    const handleReset = () => {
        setFormData({
            firstName: "",
            lastName: "",
            email: "",
            driverType: "",
            area: "",
            vehicleType: "",
            idType: "",
            idNumber: ""
        });
        setErrors({});
        setImagePreview(null);
        setIsAgreed(false);
    };

    return (
        <section className="join-as-driver">
            <Header />
            <div className="join-as-driver-container">
                <div className="join-as-worker-content">
                    <div className='overflow-hidden' style={{ top:'0px', borderRadius:'20px' }}>
                        <MySlider items={data?.[1].PageItems?.[0].value}/>
                    </div>
                </div>
                <div className="join-as-driver-main-content">
                    <div className="join-as-driver-form-title">
                        <h1>{lang=='ar'?(data?.[1].page):(data?.[1].page_en)}</h1>
                    </div>
                    <div className="join-as-driver-form">
                        <form className="main-form" onSubmit={handleSubmit}>
                            <div className="main-form-description1">
                                <p>{t('service_provider_info')}</p>
                            </div>
                            <div className="form-fields">
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">{t('first_name')}</label>
                                        <input type="text" name="firstName" value={formData.firstName} placeholder={t('enter_first_name')} onChange={handleChange} className="w-full p-2 border rounded-lg input-field" required />
                                        {errors.firstName && <span className="error">{errors.firstName}</span>}
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">{t('last_name')}</label>
                                        <input type="text" name="lastName" value={formData.lastName} placeholder={t('enter_last_name')} onChange={handleChange} className="w-full p-2 border rounded-lg input-field" required />
                                        {errors.lastName && <span className="error">{errors.lastName}</span>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">{t('email')}</label>
                                        <input type="email" name="email" value={formData.email} placeholder={t('email_placeholder')} onChange={handleChange} className="w-full p-2 border rounded-lg input-field" required />
                                        {errors.email && <span className="error">{errors.email}</span>}
                                    </div>
                                    <div className="field-group-driver">
                                        <label>{t('work_type')}</label>
                                        <div className="select-warpper">
                                            <select className={`field-group-driver-type ${errors.driverType ? 'error-border' : ''}  input-field`} name="driverType" value={formData.driverType} onChange={handleChange} required>
                                                <option value="">{t('select_work_type')}</option>
                                                <option value="plumber">{t('plumber')}</option>
                                                <option value="electrician">{t('electrician')}</option>
                                                <option value="cleaner">{t('cleaner')}</option>
                                            </select>
                                        </div>
                                        {errors.driverType && <span className="error">{errors.driverType}</span>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-erea">
                                        <label>{t('area')}</label>
                                        <input type="text" className={`${errors.area ? 'error-border' : ''}  input-field`} name="area" placeholder={t('city_placeholder')} value={formData.area} onChange={handleChange} required />
                                        {errors.area && <span className="error">{errors.area}</span>}
                                    </div>
                                    <div className="field-group-car">
                                        <label>{t('vehicle_type')}</label>
                                        <div className="select-warpper">
                                            <select className={`field-group-vehicle-type ${errors.vehicleType ? 'error-border' : ''}  input-field`} name="vehicleType" value={formData.vehicleType} onChange={handleChange} required>
                                                <option value="">{t('select_vehicle_type')}</option>
                                                <option value="motorcycle">{t('motorcycle')}</option>
                                                <option value="bicycle">{t('bicycle')}</option>
                                                <option value="car">{t('car')}</option>
                                            </select>
                                        </div>
                                        {errors.vehicleType && <span className="error">{errors.vehicleType}</span>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-id">
                                        <label>{t('id_type')}</label>
                                        <div className="select-warpper">
                                            <select className={`field-group-id-type ${errors.idType ? 'error-border' : ''}  input-field`} name="idType" value={formData.idType} onChange={handleChange} required>
                                                <option value="">{t('select_id_type')}</option>
                                                <option value="passport">{t('passport')}</option>
                                                <option value="idCard">{t('id_card')}</option>
                                                <option value="license">{t('license')}</option>
                                                <option value="residence">{t('residence')}</option>
                                            </select>
                                        </div>
                                        {errors.idType && <span className="error">{errors.idType}</span>}
                                    </div>

                                    <div className="field-group-id-num">
                                        <label>{t('id_number')}</label>
                                        <input type="text" name="idNumber" placeholder={t('id_placeholder')} value={formData.idNumber} onChange={handleChange} className={`${errors.idNumber ? 'error-border' : ''} input-field`} required />
                                        {errors.idNumber && <span className="error">{errors.idNumber}</span>}
                                    </div>
                                </div>
                                <div className="form-upload">
                                    {imagePreview && <img id="imagePreview" src={imagePreview} alt={t('preview')} />}
                                    <img id="imagePreview" src="/public/img/uploadImg.png" alt={t('preview')} />
                                    <input type="file" id="imageUpload" name="imageUpload" accept="image/*" onChange={handleImageUpload} />
                                    <label htmlFor="imageUpload">{t('upload_id_photo')}</label>
                                </div>

                                <div className="extra-info">
                                    <h3>{t('additional_info')}</h3>
                                </div>
                                <div>
                                    <div className="form-agreement">
                                        <input type="checkbox" id="terms" name="terms" checked={isAgreed} onChange={(e) => setIsAgreed(e.target.checked)} />
                                        <label htmlFor="terms"> {t('agree_to')} <span>{t('terms_conditions')}</span></label>
                                    </div>
                                    <div className="form-actions">
                                        <button type="reset" className="btn btn-reset" onClick={handleReset}>{t('reset')}</button>
                                        <button type="submit" className="btn btn-submit" disabled={!isAgreed}>{t('submit')}</button>
                                    </div>
                                </div>
                            </div>
                        </form>

                    </div>
                </div>
                                        {data?.[1].PageItems?.find(i=>i.key_en=='benefits list')?.value?.cards?.length?(
                            <div className="driver-benefits">
                                <div className="benefits-title">
                                    <h2 dangerouslySetInnerHTML={{ __html: data?.[1].PageItems?.find(i=>i.key_en=='benefits \"subtitle\"')?.value?.replace(t('shl'), `<span>${t('shl')}</span>`) }}></h2>
                                </div>
                                <div className="row w-100 py-3">
                                    {data?.[1].PageItems?.find(i=>i.key_en=='benefits list')?.value?.cards?.map((item,index)=>(
                                        <div className='col-12 col-md-6 p-3' key={index}>
                                            <div className={`benefit-item ${index%2?'left':'right'}`}>
                                                <img src={item.img} alt={item.title} loading='lazy' />
                                                <div className='benefit-item-description'>
                                                    <h3>{lang=='ar'?item.title:item.title_en}</h3>
                                                    <p>{lang=='ar'?item.description:item.description_en}</p>
                                                </div>
                                            </div>
                                        </div>
                                    ))}
                                </div>
                            </div>
                        ):null}
                <GetApp data={data?.[0]}/>
                <Footer />
                <ScrollToTop />
            </div>
        </section>
    );
};

export default JoinAsWorker;
