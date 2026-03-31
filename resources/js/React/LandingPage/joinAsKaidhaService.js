// Check if the library is loaded
// if (!window.googleMapsReact) {
//     console.error('Google Maps React library not loaded. Check CDN URL or global variable.');
// }

// // Destructure components with fallback
// const { GoogleMap, useJsApiLoader, Marker } = window.googleMapsReact || {
//     GoogleMap: () => null,
//     useJsApiLoader: () => ({ isLoaded: false }),
//     Marker: () => null
// };

import {React , useState , useEffect} from 'react';
import Header from '../Utitlities/Header.js'
import Footer from '../Utitlities/Footer.js'
import GetApp from '../Utitlities/GetApp.js';
import ScrollToTop from '../Utitlities/ScrollToTop.js';
import PhoneInput from '../CustomComponents/PhoneInput.js'
import GoogleMapPicker from '../Utitlities/GoogleMapPicker.js';
import { FontAwesomeIcon } from '@fortawesome/react-fontawesome';
import { colors } from 'laravel-mix/src/Log.js';
import { useTranslation } from 'react-i18next';
import { useLocation } from 'react-router-dom';

const JoinAsKaidhaService = ({data}) => {
    const itemClass= "input-groupp col-12 col-md-6 col-lg-4 col-xl-3 py-2 m-0"
    // const { isLoaded } = useJsApiLoader({
    //     id: 'google-map-script',
    //     googleMapsApiKey: "{{ env('GOOGLE_MAPS_API_KEY') }}" // Use Laravel env variable
    // });
    const location = useLocation()
    const [lang, setLang] = useState((new URLSearchParams(location.search)).get('lang')??'ar')

    useEffect(()=>{
        const lan = (new URLSearchParams(location.search)).get('lang')
        if(lan)setLang(lan)
    },[location.search])

    useEffect(()=>{
            document.getElementsByTagName('html')[0].style.direction = lang =='ar' ? 'rtl' :'ltr';
            document.getElementsByTagName('title')[0].innerHTML = lang == 'ar' ? 'الانضمام الى خدمة قيدها': 'join as qaidha sevice'
    },[lang])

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
        totalSalary: "",
        installments:[],
        incomeSources:[]
    });

    const [imagePreview, setImagePreview] = useState(null);
    const [isAgreed, setIsAgreed] = useState(false);
    const [errors, setErrors] = useState({});

    const handleHomeMapClick = (newLocation) => {
        // if (!event.latLng) return;
        // const newLocation = {
        //     lat: event.latLng.lat(),
        //     lng: event.latLng.lng()
        // };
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
        setFormDataValue(name,value);
    };

    const setFormDataValue = (name, value)=>{
        setFormData((prevData) => ({ ...prevData, [name]: value }));
    }

    const MobileInputValueChanged = (name,value)=>setFormDataValue(name,value)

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

    const handleAddInstallment= ()=>{
        let list = [...formData.installments, {key:Date.now() + Math.random(), amount:0,institution:''}]

        setFormDataValue("installments",list)
    }
    const handleRemoveInstallment= (item)=>{
        let list =formData.installments.filter(i=>i!=item)
        setFormDataValue("installments",[...list])
    }

    const handleAddIncomeSources= ()=>{
        let list = [...formData.incomeSources, {key:Date.now() + Math.random(), amount:0,institution:''}]

        setFormDataValue("incomeSources",list)
    }
    const handleRemoveIncomeSources= (item)=>{
        let list =formData.incomeSources.filter(i=>i!=item)
        setFormDataValue("incomeSources",[...list])
    }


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
            totalSalary: "",
            installments:[],
            incomeSources:[]
        });
        setErrors({});
        setImagePreview(null);
        setIsAgreed(false);
    };

    const { t } = useTranslation(['kaidhaService']);

    return (
        <section className="join-as-driver">
            <Header />
            <div className="join-as-driver-container">
                <p className="textkaidha" dangerouslySetInnerHTML={{ __html:
                    lang == 'ar'?
                    (data?.[1].PageItems?.find(i=>i.key_en=='description')?.value.replace('قيدها','<span>قيدها</span>'))
                    :(data?.[1].PageItems?.find(i=>i.key_en=='description')?.value_en.replace('Qaidha','<span>Qaidha</span>'))
                }}>
                </p>
                <div className="join-as-driver-main-content container p-0">
                    <div className="join-as-driver-form1 m-0 p-0">
                        <div className="styleform p-2">
                            <div className="main-form-description1">
                                <p>{t('personal_info')}</p>
                            </div>
                            <form className="row m-0 p-0" onSubmit={handleSubmit}>
                                <div className={`${itemClass}`}>
                                    <label>{t('first_name')}</label>
                                    <input type="text" name="firstName" className="input-field" value={formData.firstName} onChange={handleChange} placeholder={t('first_name')} />
                                    {errors.firstName && <span className="error">{errors.firstName}</span>}
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('father_name')}</label>
                                    <input type="text" name="fatherName" className="input-field" value={formData.fatherName} onChange={handleChange} placeholder={t('father_name')} />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('grand_father_name')}</label>
                                    <input type="text" name="grandFatherName" className="input-field" value={formData.grandFatherName} onChange={handleChange} placeholder={t('grand_father_name')}/>
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('family_name')}</label>
                                    <input type="text" name="lastName" className="input-field" value={formData.lastName} onChange={handleChange} placeholder={t('family_name')} />
                                    {errors.lastName && <span className="error">{errors.lastName}</span>}
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('birth_date')}</label>
                                    <input
                                        type={`${formData.birthDate?'date':'text'}`}
                                        name="birthDate"
                                        className="input-field"
                                        value={formData.birthDate}
                                        onFocus={(e) => (e.target.type = 'date')}
                                        onBlur={(e) => (e.target.type = 'text')}
                                        placeholder={t('birth_date')}
                                        onChange={handleChange} />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('nationality')}</label>
                                    <select name="nationality" value={formData.nationality}  className="input-field" onChange={handleChange}>
                                        <option value="سعودي">{t('Saudi')}</option>
                                        <option value="غير سعودي">{t('Non-Saudi')}</option>
                                    </select>
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('marital-status')}</label>
                                    <select name="maritalStatus" value={formData.maritalStatus} className="input-field" onChange={handleChange}>
                                        <option value="متزوج">{t('maried')}</option>
                                        <option value="أعزب">{t('single')}</option>
                                    </select>
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('family-memebers')}</label>
                                    <input type="number" name="familyMembers" value={formData.familyMembers} className="input-field" placeholder={t('family-memebers')} onChange={handleChange} />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('identity-type')}</label>
                                    <select name="idType" value={formData.idType} className="input-field" onChange={handleChange}>
                                        <option value="بطاقة هوية">{t('identity-card')}</option>
                                        <option value="إقامة">{t('iqama-card')}</option>
                                    </select>
                                    {errors.idType && <span className="error">{errors.idType}</span>}
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('id-number')}</label>
                                    <input type="text" name="idNumber" value={formData.idNumber} className="input-field" placeholder={t('id-number')} onChange={handleChange} />
                                    {errors.idNumber && <span className="error">{errors.idNumber}</span>}
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('end-date')}</label>
                                    <input
                                        type={`${formData.idExpiry?'date':'text'}`}
                                        name="idExpiry"
                                        value={formData.idExpiry}
                                        className="input-field"
                                        onFocus={(e) => (e.target.type = 'date')}
                                        onBlur={(e) => (e.target.type = 'text')}
                                        placeholder={t('end-date')}
                                        onChange={handleChange} />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('mobile-number')}</label>
                                    {/* <input type="text" name="phoneNumber" value={formData.phoneNumber} className="input-field" onChange={handleChange} /> */}
                                    <PhoneInput
                                        className="input-field"
                                        name="phoneNumber"
                                        value={formData.phoneNumber}
                                        onChange={MobileInputValueChanged}
                                        required = {true}
                                        placeholder={t('mobile-number')}
                                    />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('whatsapp-number')}</label>
                                    {/* <input type="text" name="whatsappNumber" value={formData.whatsappNumber} className="input-field" onChange={handleChange} /> */}
                                    <PhoneInput
                                        className="input-field"
                                        name="whatsappNumber"
                                        value={formData.whatsappNumber}
                                        onChange={MobileInputValueChanged}
                                        required = {true}
                                        placeholder={t('whatsapp-number')}
                                    />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('email')}</label>
                                    <input type="email" name="email" value={formData.email} className="input-field" placeholder={t('email')} onChange={handleChange} />
                                    {errors.email && <span className="error">{errors.email}</span>}
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('house-type')}</label>
                                    <select name="homeType" value={formData.homeType} className="input-field" onChange={handleChange}>
                                        <option value="شقة">{t('department')}</option>
                                        <option value="فيلا">{t('villa')}</option>
                                    </select>
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('house-status')}</label>
                                    <select name="homeOwnership" value={formData.homeOwnership} className="input-field" onChange={handleChange}>
                                        <option value="أجار">{t('rient')}</option>
                                        <option value="ملك">{t('own')}</option>
                                    </select>
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('city')}</label>
                                    <input type="text" name="city" value={formData.city} className="input-field" placeholder={t('city')} onChange={handleChange} />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label>{t('district')}</label>
                                    <input type="text" name="district" value={formData.district} className="input-field" placeholder={t('district')} onChange={handleChange} />
                                </div>
                                <div className={`input-groupp col-12 col-md-10 col-lg-8 py-3`}>
                                    <label>{t('home-detailed-address')}</label>
                                    <input type="text" name="fullAddress" placeholder={t('home-detailed-address-example')} className="input-field" value={formData.fullAddress} onChange={handleChange} />
                                </div>
                                <div className="input-groupp col-12 col-md-8 overflow-hidden">
                                    <label>{t('home-determine')}</label>

                                    <GoogleMapPicker
                                        className="d-flex"
                                        location={selectedHomeLocation}
                                        selectLocation={handleHomeMapClick}
                                    />
                                    {/* {isLoaded ? (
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
                                    )} */}
                                </div>
                                <div className={`pt-4`}>
                                    <div className="main-form-description1">
                                        <p>{t('work-details')}</p>
                                    </div>
                                </div>
                                <div className={`${itemClass}`}>
                                    <label htmlFor="companyName">{t('company-name')}<span>*</span></label>
                                    <input type="text" id="companyName" className="input-field" placeholder={t('company-name')} name="companyName" value={formData.companyName} onChange={handleChange} required />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label htmlFor="jobTitle">{t('job-title')}<span>*</span></label>
                                    <input type="text" id="jobTitle" className="input-field" placeholder={t('job-title')} name="jobTitle" value={formData.jobTitle} onChange={handleChange} required />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label htmlFor="yearsOfExperience">{t('years-of-work')}<span>*</span></label>
                                    <input type="number" id="yearsOfExperience" className="input-field" placeholder={t('years-of-work')} name="yearsOfExperience" value={formData.yearsOfExperience} onChange={handleChange} required />
                                </div>
                                <div className={`${itemClass}`}>
                                    <label htmlFor="totalSalary">{t('total-salary')}<span>*</span></label>
                                    <input type="number" id="totalSalary" className="input-field" name="totalSalary" placeholder={t('total-salary')} value={formData.totalSalary} onChange={handleChange} required />
                                </div>
                                <div className={`input-groupp col-12 col-md-10 col-lg-8 py-2`}>
                                    <label>{t('detailed-work-address')}<span>*</span></label>
                                    <input type="text" name="workAddress" className="input-field" placeholder={t('detailed-work-address-example')} value={formData.workAddress} onChange={handleChange} />
                                </div>
                                <div className="input-groupp col-12 col-md-8 overflow-hidden" style={{ paddingTop: '20px' }}>
                                    <GoogleMapPicker
                                        className="d-flex"
                                        location={selectedLocation}
                                        selectLocation={handleMapClick}
                                    />
                                </div>
                                {/* {isLoaded ? (
                                    <div className="input-groupp col-12" style={{ marginTop: '20px' }}>
                                        <label>حدد موقع العمل</label>
                                        <input
                                            type="text"
                                            name="workLocation"
                                            className="input-field"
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
                                ) : (
                                    <p>جارٍ تحميل الخريطة...</p>
                                )} */}
                                <div className='py-5'></div>
                                <div className={`${itemClass} pt-3`}>
                                    <p>{t('do-you-have-installments')}</p>
                                </div>
                                <div className="d-flex">
                                    <div className="button-I" onClick={handleAddInstallment}>
                                        {t('add-installment')}
                                    </div>
                                </div>
                                <div className="py-3">
                                    {
                                        formData.installments.length?
                                        formData.installments.map((item,index)=>(
                                            <Installment key={item.key} item={item} onDelete={handleRemoveInstallment}/>
                                        )):''
                                    }
                                </div>
                                <div className={`pt-4`}>
                                    <div className="main-form-description2">
                                        <p>{t('work-details')}</p>
                                    </div>
                                </div>
                                <div className="d-flex">
                                    <div className="button-I" onClick={handleAddIncomeSources}>
                                        {t('add-income-source')}
                                    </div>
                                </div>
                                <div className="py-3">
                                    {
                                        formData.incomeSources.length?
                                        formData.incomeSources.map((item,index)=>(
                                            <IncomeSource key={item.key} item={item} onDelete={handleRemoveIncomeSources}/>
                                        )):''
                                    }
                                </div>
                                <div className="form-actions full-width">
                                    <button type="button" className="btn btn-reset" onClick={handleReset}>{t('reset')}</button>
                                    <button type="submit" className="btn btn-submit" >{t('send')}</button>
                                </div>
                            </form>
                        </div>
                    </div>
                </div>
                <GetApp data={data?.[0]}/>
                <Footer />
                <ScrollToTop />
            </div>
        </section>
    );
};
export default JoinAsKaidhaService;

const Installment = (props)=>{
    const [amount, setAmount] = useState(props.item.amount);
    const [institution, setInstitution] = useState(props.item.institution);

    const { t } = useTranslation(['kaidhaService']);

    const OnAmountChange = (e)=>{
        if(e){
            setAmount(e.target.value)
        }
    }

    const OnInstitutionChange = (e)=>{
        if(e){
            setInstitution(e.target.value)
        }
    }

    const onDelete = (e)=>{
        props.onDelete(props.item)
    }
    return(
        <div className="row py-2" >
            <div className="col-12 col-md-3">
                <div className="d-flex flex-column justify-content-end">
                    <label className="py-2">
                        {t('obligation-amount')}

                    </label>
                    <input type="text" className="input-field" value={amount} onChange={OnAmountChange} />
                </div>
            </div>
            <div className="col-12 col-md-6">
                <div className="row m-0">
                    <div className="col m-0">
                        <div className="d-flex flex-column justify-content-end">
                            <label className="py-2">{t('obligation-inistituation')}</label>
                            <input type="text" className="input-field" value={institution} onChange={OnInstitutionChange} />
                        </div>
                    </div>
                    <div className="col-auto d-flex flex-column justify-content-end m-0">
                        <div className="button-II" onClick={onDelete}>{t('remove')}</div>
                    </div>
                </div>

            </div>
        </div>
    )
}

const IncomeSource = (props)=>{
    const [amount, setAmount] = useState(props.item.amount);
    const [institution, setInstitution] = useState(props.item.institution);

    const { t } = useTranslation(['kaidhaService']);

    const OnAmountChange = (e)=>{
        if(e){
            setAmount(e.target.value)
        }
    }

    const OnInstitutionChange = (e)=>{
        if(e){
            setInstitution(e.target.value)
        }
    }

    const onDelete = (e)=>{
        props.onDelete(props.item)
    }
    return(
        <div className="row py-2">
            <div className="col-12 col-md-3">
                <div className="d-flex flex-column justify-content-end input-groupp">
                    <label className="py-2">{t('amount')}</label>
                    <input type="text" className="input-field" value={amount} onChange={OnAmountChange} />
                </div>
            </div>
            <div className="col-12 col-md-6">
                <div className="row m-0">
                    <div className="col m-0">
                        <div className="d-flex flex-column justify-content-end input-groupp">
                            <label className="py-2">{t('income-inistitution')}</label>
                            <input type="text" className="input-field" value={institution} onChange={OnInstitutionChange} />
                        </div>
                    </div>
                    <div className="col-auto d-flex flex-column justify-content-end m-0">
                        <div className="button-II" onClick={onDelete}>{t('remove')}</div>
                    </div>
                </div>

            </div>
        </div>
    )
}
