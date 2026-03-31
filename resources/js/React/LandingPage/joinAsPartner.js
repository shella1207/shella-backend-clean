import {React , useState , useEffect} from 'react';
import Header from '../Utitlities/Header.js'
import Footer from '../Utitlities/Footer.js'
import GetApp from '../Utitlities/GetApp.js';
import ScrollToTop from '../Utitlities/ScrollToTop.js';
import PhoneInput from '../CustomComponents/PhoneInput.js'
import MySlider from '../Utitlities/MySlider.js';
import { useTranslation } from 'react-i18next';
import { useLocation } from 'react-router-dom';
import { Watch } from 'react-loader-spinner';
import GoogleMapPicker from '../Utitlities/GoogleMapPicker.js';
import axios from 'axios';

// Add this Modal component at the top of your file (before JoinAsPartner)
const Modal = ({ isOpen, onClose, title, message }) => {
  if (!isOpen) return null;

  return (
    <div style={{
      position: 'fixed',
      top: 0,
      left: 0,
      right: 0,
      bottom: 0,
      backgroundColor: 'rgba(0, 0, 0, 0.5)',
      display: 'flex',
      justifyContent: 'center',
      alignItems: 'center',
      zIndex: 2000,
    }}>
      <div style={{
        background: 'white',
        padding: '20px',
        borderRadius: '8px',
        maxWidth: '500px',
        width: '90%',
      }}>
        <div style={{ display: 'flex', justifyContent: 'space-between', alignItems: 'center' }}>
          <h3>{title}</h3>
          <button onClick={onClose} style={{ background: 'none', border: 'none', fontSize: '20px', cursor: 'pointer' }}>
            &times;
          </button>
        </div>
        <div style={{ margin: '20px 0' }}>
          {message}
        </div>
        <button 
          onClick={onClose} 
          style={{ 
            padding: '8px 16px', 
            background: '#4fa94d', 
            color: 'white', 
            border: 'none', 
            borderRadius: '4px', 
            cursor: 'pointer' 
          }}
        >
          OK
        </button>
      </div>
    </div>
  );
};

const JoinAsPartner = ({pageData}) => {
    const { t } = useTranslation(['joinAsPartner']);

    // Add modal state
    const [modal, setModal] = useState({
      isOpen: false,
      title: '',
      message: ''
    });

    const closeModal = () => {
      setModal({ ...modal, isOpen: false });
    };

    const location = useLocation()
    const [lang, setLang] = useState((new URLSearchParams(location.search)).get('lang')??'ar')

    useEffect(()=>{
        const lan = (new URLSearchParams(location.search)).get('lang')
        if(lan)setLang(lan)
    },[location.search])

    useEffect(()=>{
            document.getElementsByTagName('html')[0].style.direction = lang =='ar' ? 'rtl' :'ltr';
            document.getElementsByTagName('title')[0].innerHTML = lang == 'ar' ? 'التسجيل كشريك تاجر': 'join as parter'
    },[lang])

    const [loading , setLoading] = useState(true)
    const [modules, setModules] = useState(null)
    const [zonesList , setZonesList] = useState(null)
    const [imagePreview, setImagePreview] = useState(null);
    const [selectedLocation, setSelectedLocation] = useState(null);
    const [selectedLocationAdress, setSelectedLocationAdress] = useState(null);
    const [confirmPassword , setConfirmPassword] = useState("")
    const [data, setDat] = useState(pageData)
    const [formData, setFormData] = useState({
        f_name: "",
        l_name: "",
        latitude: "",
        longitude: "",
        address:"",
        email: "",
        phone: "",
        password: "",
        zone_id:"",
        module_id:"",
        logo:null,
        tax:""
    });

    const setFormDataValue = (name, value)=>{
        setFormData((prevData) => ({ ...prevData, [name]: value }));
    }

    const getZones = ()=>{
        setLoading(true)
        axios.get("/api/v1/zone/list")
        .then(response=>{
                setZonesList(response.data)
                setFormDataValue('zone_id',response.data?.[0].id)
            }
        ).finally(()=>setLoading(false))
    }

    const getMoudels = ()=>{
        if(zonesList?.length){
            setLoading(true)
            axios.get(`/api/v1/module?zone_id=${formData?.zone_id}`)
            .then(response=>{
                    setModules(response.data)
                    setFormDataValue('module_id',response.data?.[0].id)
                }
            ).finally(()=>setLoading(false))
        }
    }

    const getFormData = (data)=>{
        const newForm = new FormData();

        Object.keys(data).forEach((key) => {
            if (data[key]) {
                newForm.append(key,data[key])
            }
        });

        return newForm
    }



    useEffect(()=>{ getZones() },[])
    useEffect(()=>{ getMoudels() },[formData.zone_id])


    const [isAgreed, setIsAgreed] = useState(false);
    const [errors, setErrors] = useState({});

    const handleChange = (e) => {
        const { name, value } = e.target;
        setFormDataValue(name,value);
    };



    const MobileInputValueChanged = (name,value)=>setFormDataValue(name,value)

    const validateForm = () => {
        let isValid = true;
        let newErrors = {};

        if (!formData.f_name) {
            newErrors.f_name = t('store_name_required');
            isValid = false;
        }
        if(formData.password != confirmPassword){
            newErrors.confirmPassword = t('password-not-identical');
            isValid = false;
        }
        setErrors(newErrors);
        return isValid;
    };

    const handleSubmit = (e) => {
        e.preventDefault();

        const isValid = validateForm();

        if (!isAgreed) {
            setModal({
                isOpen: true,
                title: t('error'),
                message: t('agree_terms_alert')
            });
            return;
        }

        if (isValid) {
            try {
                setLoading(true)
                axios.post('https://shellafood.com/api/v1/vendor/register', getFormData(formData) ,{ headers: {'Content-Type': 'multipart/form-data', 'X-LANG':lang}})
                .then(response=>{
                    if(response.data.errors) {
                        response.data.errors.forEach(ee=>setErrors((pe)=>({...pe,[ee.code]:ee.message})));
                        setModal({
                            isOpen: true,
                            title: lang =='ar' ? 'فشل التسجيل' :'Registration Failed',
                            message: lang =='ar' ? 'فشل التسجيل, الرجاء المحاولة مرة أخرى' : 'Registration failed, Please try again',
                                // response.data.errors.map(e => e.message).join('\n')
                        });
                    } else {
                        handleReset();
                        setModal({
                            isOpen: true,
                            title: lang =='ar' ? 'تم التسجيل بنجاح' : 'Registration Successful',
                            message: lang =='ar' ? 'تم التسجيل بنجاح, سوف يتم التواصل معك من قبل فريق شلة' : 'Registration successful, you will be contacted by Shella team',
                        });
                    }
                }).catch(error => {
                    setModal({
                        isOpen: true,
                        title: lang =='ar' ? 'فشل التسجيل' :'Registration Failed',
                        message: lang =='ar' ? 'فشل التسجيل, الرجاء المحاولة مرة أخرى' : 'Registration failed, Please try again',
                        // title: t('error'),
                        // message: error.response?.data?.message || t('registration_failed')
                    });
                }).finally(()=>setLoading(false))
            } catch (error) {
                setModal({
                    isOpen: true,
                    title: lang =='ar' ? 'فشل التسجيل' :'Registration Failed',
                    message: lang =='ar' ? 'فشل التسجيل, الرجاء المحاولة مرة أخرى' : 'Registration failed, Please try again',
                    // title: t('error'),
                    // message: t('registration_failed')
                });
                setLoading(false)
                throw error;
            }
        }
    };

    const handleReset = () => {
        setFormData({
        f_name: "",
        l_name: "",
        latitude: "",
        longitude: "",
        address:"",
        email: "",
        phone: "",
        password: "",
        zone_id:"",
        module_id:"",
        logo:null,
        tax:""
        });
        setErrors({});
        setIsAgreed(false);
    };


    const handleImageUpload = (e) => {
        const file = e.target.files[0];
        if (file) {
            setImagePreview(URL.createObjectURL(file))
            setFormDataValue('logo',file)
        }
    };


    const handleMapClick = (newLocation) => {
        if (!newLocation) return;
        setSelectedLocation(newLocation)
        setFormData(prev => ({
            ...prev,
            latitude: `${newLocation.lat}`,
            longitude: `${newLocation.lng}`
        }));
    };

    return <section className="join-as-driver">
            {
                loading?(
                    <div className='position-fixed w-100 h-100 top-0 start-0 d-flex flex-column' style={{ background:'rgba(255,255,255,0.8)' ,zIndex:1000}}>
                        <div className="d-flex justify-content-center m-auto w-100 h-100">
                            <Watch
                                visible={true}
                                height="80"
                                width="80"
                                radius="48"
                                color="#4fa94d"
                                ariaLabel="watch-loading"
                                wrapperStyle={{}}
                                wrapperClass="m-auto d-flex justify-content-center"
                            />
                        </div>
                    </div>
                ):null
            }
            <Header />
            <div className="join-as-driver-container">
                <div className="join-as-partner-content">
                    <div className='overflow-hidden' style={{ top:'0px', borderRadius:'20px' }}>
                        <MySlider items={pageData?.[1].PageItems?.[0].value}/>
                    </div>
                </div>
                <div className="join-as-driver-main-content">
                    <div className="join-as-driver-form-title">
                        <h1>{lang=='ar'?(data?.[1].page):(data?.[1].page_en)}</h1>
                        <p className="textsh">{lang=='ar'?(data?.[1].PageItems.find(i=>i.key_en=="description").value):(data?.[1].PageItems.find(i=>i.key_en=="description").value_en)}</p>
                    </div>
                    <div className="join-as-driver-form position-relative">

                        <form className="main-form" onSubmit={handleSubmit}>
                            <div className="main-form-description">
                                <p>{t('store_info')}</p>
                            </div>
                            <div className="form-fields">
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">{t('first_name')}</label>
                                        <input type="text" name="f_name" value={formData.f_name} placeholder={t('first_name')} onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">{t('last_name')}</label>
                                        <input type="text" name="l_name" value={formData.l_name} placeholder={t('last_name')} onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                </div>
                                <div className='field-group-items'>
                                    <div className="field-group-email">
                                        <label>{t('email')}</label>
                                        <input type="email" className={`input-field ${errors.email ? 'error-border' : ''}`} name="email" placeholder={t('email_placeholder')} value={formData.email} onChange={handleChange} required />
                                        {errors.email && <span className="error">{errors.email}</span>}
                                    </div>
                                    <div className="field-group-driver">
                                        <label>{t("phone")}</label>
                                        <div className=''>
                                            <PhoneInput
                                                className="w-full rounded-lg input-field"
                                                name="phone"
                                                value={formData.phone}
                                                onChange={MobileInputValueChanged}
                                                required={true}
                                                placeholder={t('mobile_number')}
                                            />
                                            <input
                                                name="phone"
                                                value={formData.phone}
                                                hidden
                                            />
                                            {errors.phone && <span className="error">{errors.phone}</span>}
                                        </div>
                                    </div>
                                </div>
                                <div className='field-group-items'>
                                    <div className="field-group-email">
                                        <label>{t('password')}</label>
                                        <input type="password" className={`input-field`} name="password" placeholder={t('password')} value={formData.password} onChange={handleChange} required />
                                        {errors.password && <span className="error">{errors.password}</span>}
                                    </div>
                                    <div className="field-group-email">
                                        <label>{t('password-confirmation')}</label>
                                        <input type="password" className={`input-field`} name="password_confirmation" placeholder={t('password-confirmation')} value={confirmPassword} onChange={a=>setConfirmPassword(a.target.value)} required />
                                        {errors.confirmPassword && <span className="error">{errors.confirmPassword}</span>}
                                    </div>
                                </div>
                                <div className='field-group-items'>
                                    <div className="field-group-driver">
                                        <label>{t('zone')}</label>
                                        <div className="select-warpper">
                                            <select className={`field-group-driver-type input-field`} name="zone_id" value={formData.zone_id} onChange={handleChange} required>
                                                {
                                                    zonesList?.map((i)=>(<option value={i.id} defaultValue={zonesList?.[0].id}>{i.name}</option>))
                                                }
                                            </select>
                                        </div>
                                    </div>
                                    <div className="field-group-driver">
                                        <label>{t('module')}</label>
                                        <div className="select-warpper">
                                            <select className={`field-group-driver-type input-field`} name="module_id" value={formData.module_id} onChange={handleChange} required>
                                                {
                                                    modules?.map((i)=>(<option value={i.id} defaultValue={modules?.[0].id}>{i.module_name}</option>))
                                                }
                                            </select>
                                        </div>
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">{t('tax_number')}</label>
                                        <input type="text" name="tax" value={formData.tax} placeholder="XX XXXX XXXXXX" onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                </div>

                                {/* <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label className="block text-gray-700">{t('store_name_english')}</label>
                                        <input type="text" name="fullName" value={formData.fullName} placeholder="moon market" onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                    <div className="field-group-family">
                                        <label className="block text-gray-700">{t('id_number')}</label>
                                        <input type="text" name="idNumber" placeholder={t('id_placeholder')} value={formData.idNumber} onChange={handleChange} className="w-full rounded-lg input-field" required />
                                    </div>
                                </div> */}

                                <div className="field-group-items flex-column col-12 col-md-8 overflow-hidden p-1">
                                    <label>{t('home-determine')}</label>
                                    {/* <div className="d-flex input-field">
                                        <div class="material-symbols-outlined m-auto px-2" style={{ color:'#D8D8D8' }}>
                                            search
                                        </div>
                                        <input
                                            type="text"
                                            name="homeLocation"
                                            placeholder="saudi arabia gcc656 mmt 11m"
                                            value={formData.homeLocation || ''}
                                            readOnly
                                            className="border-0 p-0"
                                        />
                                    </div> */}
                                    {errors.latitude && <span className="error">{errors.latitude}</span>}
                                    {errors.longitude && <span className="error">{errors.longitude}</span>}
                                    <GoogleMapPicker
                                        className="d-flex"
                                        location={selectedLocation}
                                        setLocation={handleMapClick}
                                        setAdress={(a)=>setFormDataValue('address',a)}
                                    />

                                <div className="form-upload" onClick={()=>{ document.getElementById("imageUpload").click() }}>
                                    <img id="imagePreview" src={imagePreview??"/public/img/uploadImg.png"} style={{ maxWidth:100 , maxHeight:60 }} alt="Preview" />
                                    <input type="file" id="imageUpload" name="identity_image" accept="image/*" onChange={handleImageUpload} />
                                    <label htmlFor="imageUpload">{t('upload_logo')}</label>
                                </div>
                                </div>


                                <div className="extra-info">
                                    <h3>{t('additional_info')}</h3>
                                </div>
                                <div>
                                    <div className="form-agreement">
                                        <input type="checkbox" id="terms" name="terms" checked={isAgreed} onChange={(e) => setIsAgreed(e.target.checked)} />
                                        <label htmlFor="terms" className='px-2'> {t('agree_to')} <span>{t('terms_conditions')}</span></label>
                                    </div>
                                    <div className="form-actions">
                                        <button type="reset" className="btn btn-reset" onClick={handleReset}>{t('reset')}</button>
                                        <button type="submit" className="btn btn-submit" disabled={!isAgreed}>{t('submit')}</button>
                                    </div>
                                </div>
                            </div>
                        </form>
                        <Modal 
                            isOpen={modal.isOpen}
                            onClose={closeModal}
                            title={modal.title}
                            message={modal.message}
                        />
                        {data?.[1].PageItems?.find(i=>i.key_en=='benefits list').value.cards.length?(
                            <>
                            <div className="driver-benefits">
                                <div className="benefits-title">
                                    <h2>{t('partner_benefits_title')} <span>{t('shl')}</span></h2>
                                </div>
                            </div>
                            <div className="container1">
                                <img src="/public/img/Shellalogo.png" alt={t('logo')} className="logo1" />
                                <div className="features">
                                    {data?.[1].PageItems?.find(i=>i.key_en=='benefits list').value.cards.map((i, index)=>(
                                        <div className="feature" key={index}>
                                            <img src={i.img} alt={t('icon')} />
                                            <h3>{lang=='ar'?i.title:i.title_en}</h3>
                                            <p>{lang=='ar'?i.description:i.description_en}</p>
                                        </div>
                                    ))}
                                </div>
                            </div></>
                        ):null}

                        <div className="contai">
                            <div className="subscription">
                                <h2>{t('subscribe_title')}</h2>
                                <p>{t('subscribe_description')}</p>
                                <div className="row m-0 w-100 flex-column-reverse flex-sm-row">
                                    <div className="col-12 col-sm-auto m-auto p-1">
                                        <button className="subbutton my-auto w-100">{t('subscribe')}</button>
                                    </div>
                                    <div className="col m-0 p-1">
                                        <input type="email" name="email" value={formData.email} placeholder={t('email_placeholder')} className="rounded-lg input-field my-auto w-100" required />
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
                {data?(<GetApp data={data?.[0].PageItems?.[3]}/>):(null)}
                <Footer />
                <ScrollToTop />
            </div>
        </section>
    ;
};

export default JoinAsPartner;
