import {React , useState , useEffect} from 'react';
import Header from '../Utitlities/Header.js'
import Footer from '../Utitlities/Footer.js'
import GetApp from '../Utitlities/GetApp.js';
import ScrollToTop from '../Utitlities/ScrollToTop.js';
import PhoneInput from '../CustomComponents/PhoneInput.js'
import MySlider from '../Utitlities/MySlider.js';
import { useTranslation } from 'react-i18next';
import { useLocation } from 'react-router-dom';
import axios from 'axios';
import { Watch } from 'react-loader-spinner';

const JoinAsAdriver = ({pageData}) => {
    const { t } = useTranslation(['joinAsDriver']);
    const [data , setData] = useState(pageData)
    const [zonesList , setZonesList] = useState(null)
    const [loading , setLoading] = useState(false)
    const [confirmPassword , setConfirmPassword] = useState()

    const location = useLocation()
    const [lang, setLang] = useState((new URLSearchParams(location.search)).get('lang')??'ar')

    useEffect(()=>{
        const lan = (new URLSearchParams(location.search)).get('lang')
        if(lan)setLang(lan)
    },[location.search])

    useEffect(()=>{
            document.getElementsByTagName('html')[0].style.direction = lang =='ar' ? 'rtl' :'ltr';
            document.getElementsByTagName('title')[0].innerHTML = lang == 'ar' ? 'التسجيل كسائق توصيل': 'join as driver'
    },[lang])

    useEffect(()=>{
        setLoading(true)
        axios.get("/api/v1/zone/list")
        .then(response=>{
                setZonesList(response.data)
                changeFormData('zone_id' , response.data?.[0].id)
                setLoading(false)
            }
        ).finally(a=>setLoading(false))
    },[])

    // State for form inputs
    const [formData, setFormData] = useState({
            f_name: '',
            l_name: '',
            email: '',
            phone:'',
            identity_number:'',
            driving_license_image:null,
            driver_license_image:null,
            identity_type:'',
            identity_image:null,
            zone_id:'',
            password:''
    });

    // State for validation errors
    const [errors, setErrors] = useState({
            f_name: '',
            l_name: '',
            email: '',
            phone:'',
            identity_number:'',
            identity_image:'',
            driving_license_image:'',
            driver_license_image:'',
            identity_type:'',
            zone_id:'',
            password:''
    });


    // State for image preview and agreement
    const [imagePreview, setImagePreview] = useState({
        identity_image:null,
        driving_license_image:null,
        driver_license_image:null
    });
    const [isAgreed, setIsAgreed] = useState(false);

    // Handle input changes
    const handleChange = (e) => {
        const { name, value } = e.target;
        changeFormData(name,value)
    };

    const changeFormData = (name,value) => {
        setFormData((prevData) => ({ ...prevData, [name]: value }));
        setErrors((prevErrors) => ({ ...prevErrors, [name]: '' }));
    }

    // Handle file upload and preview
    const handleImageUpload = (e) => {
        const file = e.target.files[0];
        if (file) {
            setImagePreview( prev => ({...prev , [e.target.name]:URL.createObjectURL(file)}) )
            changeFormData(e.target.name,file)
        }
    };

    // Validate form fields
    const validateForm = () => {
        const newErrors = {};
        let isValid = true;

        /*Object.keys(formData).forEach((key) => {
            if (!formData[key]) {
                newErrors[key] = t('field_required');
                isValid = false;
            }
        });*/

        if (formData.email && !/\S+@\S+\.\S+/.test(formData.email)) {
            newErrors.email = t('invalid_email');
            isValid = false;
        }
        if(formData.password != confirmPassword){
            newErrors.confirmPassword = t('password-not-identical');
            isValid = false;
        }

        setErrors(newErrors);
        return isValid;
    };


    // Handle form submission
    const handleSubmit = (e) => {
        e.preventDefault();

        const isValid = validateForm();

        if (!isAgreed) {
            alert(t('agree_terms_alert'));
            return;
        }

        console.log(formData)
        console.log(isValid)
        if (isValid) {
            try {
            setLoading(true)
              axios.post('http://localhost:8000/api/v1/delivery-man/store', new FormData(e.target),{'headers':{'X-LANG':lang}})
                .then(response=>{
                    console.log(response)
                    if(response.data.errors)response.data.errors.forEach(ee=>setErrors((pe)=>({...pe,[ee.code]:ee.message})))
                    else handleReset();

                    console.log(errors)
                }).finally((a)=>setLoading(false))
            } catch (error) {
              console.log('Error:', error);
              setLoading(false)
              throw error;
            }
        }
    };

    // Handle reset
    const handleReset = () => {
        setFormData({
            f_name: '',
            l_name: '',
            email: '',
            phone:'',
            identity_number:'',
            identity_type:'',
            identity_image:null,
            driving_license_image:null,
            driver_license_image:null,
            zone_id:'',
            password:''
        });
        setErrors({
            f_name: '',
            l_name: '',
            email: '',
            phone:'',
            identity_number:'',
            identity_image:'',
            driving_license_image:'',
            driver_license_image:'',
            identity_type:'',
            zone_id:'',
            password:''
        });
        setImagePreview(null);
        setIsAgreed(false);
    };

    return (
        <section className="join-as-driver">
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
                    <div className='overflow-hidden' style={{ top:'0px', borderRadius:'20px'  }}>
                        <MySlider items={data?.[1].PageItems?.[0].value}/>
                    </div>
                </div>
                <div className="join-as-driver-main-content">
                    <div className="join-as-driver-form-title">
                        <h1>{lang=='ar'?(data?.[1].page):(data?.[1].page_en)}</h1>
                    </div>
                    <div className="join-as-driver-form">
                        <form className="main-form" action="/api/v1/delivery-man/store" method="POST" enctype="multipart/form-data" onSubmit={handleSubmit}>
                            <div className="main-form-description">
                                 <p>{t('driver_info')}</p>
                            </div>
                            <div className="form-fields">
                                <div className="field-group">
                                    <div className="field-group-items">
                                        <div className="field-group-name">
                                            <label>{t('first_name')}</label>
                                            <input type="text" className={`input-field `} name="f_name" value={formData.f_name} onChange={handleChange} placeholder={t('first_name_placeholder')} required />
                                        </div>
                                        <div className="field-group-family">
                                            <label>{t('family_name')}</label>
                                            <input type="text" className={`input-field ${errors.firstName ? 'error-border' : ''}`} name="l_name" placeholder={t('family_name_placeholder')} value={formData.l_name} onChange={handleChange} required />
                                        </div>
                                    </div>
                                    <div className="field-group-items">
                                        <div className="field-group-email">
                                            <label>{t('email')}</label>
                                            <input type="email" className={`input-field ${errors.email ? 'error-border' : ''}`} name="email" placeholder={t('email_placeholder')} value={formData.email} onChange={handleChange} required />
                                            {errors.email && <span className="error">{errors.email}</span>}
                                        </div>
                                        <div className="field-group-driver">
                                            <label>{t("phone")}</label>
                                            <div className=''>
                                                <PhoneInput
                                                    className="input-field"
                                                    name="mobile-phone"
                                                    value={formData.phone}
                                                    onChange={(name,value)=>{changeFormData(name,value);changeFormData("phone",value)}}
                                                    required = {true}
                                                    placeholder={t('phone')}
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
                                    <div className="field-group-items">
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
                                    <div className="field-group-items">
                                        <div className="field-group-id">
                                            <label>{t('id_type')}</label>
                                            <div className="select-warpper">
                                                <select className={`field-group-id-type input-field ${errors.identity_type ? 'error-border' : ''}`} name="identity_type" value={formData.identity_type} onChange={handleChange} required>
                                                    <option value="passport" defaultValue="">{t('passport')}</option>
                                                    <option value="nid">{t('id_card')}</option>
                                                    <option value="driving_license">{t('license')}</option>
                                                    <option value="residence">{t('residence')}</option>
                                                </select>
                                            </div>
                                            {errors.identity_type && <span className="error">{errors.identity_type}</span>}
                                        </div>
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
                                    </div>
                                    <div className='field-group-items'>
                                        <div className="field-group-id-num">
                                            <label>{t('id_number')}</label>
                                            <input type="text" name="identity_number" placeholder={t('id_placeholder')} value={formData.identity_number} onChange={handleChange} className={`input-field ${errors.identity_number ? 'error-border' : ''}`} required />
                                            {errors.identity_number && <span className="error">{errors.identity_number}</span>}
                                        </div>
                                    </div>
                                </div>
                            </div>
                            <div className='d-flex flex-wrap justify-content-start'>
                                <div className="form-upload w-auto" onClick={()=>{ document.getElementById("imageUpload").click() }}>
                                    <img id="imagePreview" src={imagePreview?.identity_image??"/public/img/uploadImg.png"} style={{ maxWidth:100 , maxHeight:60 }} alt="Preview" />
                                    <input type="file" id="imageUpload" name="identity_image" accept="image/*" onChange={handleImageUpload} />
                                    <label htmlFor="imageUpload">{t('upload_id')}</label>
                                </div>
                                <div className="form-upload w-auto" onClick={()=>{ document.getElementById("driving_license_image").click() }}>
                                    <img id="imagePreview" src={imagePreview?.driving_license_image??"/public/img/uploadImg.png"} style={{ maxWidth:100 , maxHeight:60 }} alt="Preview" />
                                    <input type="file" id="driving_license_image" name="driving_license_image" accept="image/*" onChange={handleImageUpload} />
                                    <label htmlFor="driving_license_image">{t('upload_driving_license')}</label>
                                </div>
                                <div className="form-upload w-auto" onClick={()=>{ document.getElementById("driver_license_image").click() }}>
                                    <img id="imagePreview" src={imagePreview?.driver_license_image??"/public/img/uploadImg.png"} style={{ maxWidth:100 , maxHeight:60 }} alt="Preview" />
                                    <input type="file" id="driver_license_image" name="driver_license_image" accept="image/*" onChange={handleImageUpload} />
                                    <label htmlFor="driver_license_image">{t('upload_driver_license')}</label>
                                </div>
                            </div>
                            <div className="extra-info">
                                <h3>{t('additional_info')}</h3>
                            </div>
                            <div>
                                <div className="form-agreement">
                                    <input type="checkbox" id="terms" name="terms" checked={isAgreed} onChange={(e) => setIsAgreed(e.target.checked)} />
                                    <label htmlFor="terms" className='px-2'>{t('agree_to')} <span>{t('terms_conditions')}</span></label>
                                </div>
                                <div className="form-actions">
                                    <button type="reset" className="btn btn-reset" onClick={handleReset}>{t('reset')}</button>
                                    <button type="submit" className="btn btn-submit" disabled={!isAgreed}>{t('submit')}</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <Benifits cards={data?.[1].PageItems.find(i=>i.key_en=="Benefits cards").value.cards}/>
                {data?(<GetApp data={data?.[0].PageItems?.[3]}/>):(null)}
                <Footer />
                <ScrollToTop />
            </div>
        </section>
    )
}

function Benifits({cards}){
    const { t } = useTranslation(['joinAsDriver']);

    const [lang, setLang] = useState('ar')
    const location = useLocation()
    useEffect(()=>{
        const lan = (new URLSearchParams(location.search)).get('lang')
        if(lan)setLang(lan)
    },[location.search])

    return(
    <div className="driver-benefits pt-5">
        <div className="benefits-title">
             <h3>{t('benefits_title')} <span>{t('shl')}</span></h3>
        </div>
        <div className="row w-100 py-3">
            {
                cards?.map((item,index)=>(
                <div className='col-12 col-lg-6 p-3'>
                    <div className={`benefit-item ${index%2?'left':'right'}`}>
                        <img src={item.img} alt={lang=='ar'?item.title:item.title_en} loading='lazy' />
                        <div className='benefit-item-description'>
                            <h3>{lang=='ar'?item.title:item.title_en}</h3>
                            <p>{lang=='ar'?item.description:item.description_en}</p>
                        </div>
                    </div>
                </div>
                ))
            }
        </div>
    </div>)
}

export default JoinAsAdriver;
