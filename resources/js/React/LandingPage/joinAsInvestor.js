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
import { random } from 'lodash';
import axios from 'axios';

const JoinAsInvestor = ({data}) => {
    const [authenticated, setAuthenticated] = useState(false);
    const [nfathCode, setNfathCode] = useState(null);
    const [nafathSigned, setNafathSigned] = useState(false);
    const [showNafathPopup, setShowNafathPopup] = useState(false);
    const [nafathInterval, setNafathInterval] = useState(null);
    const [showContractPopup, setShowContractPopup] = useState(false);
    const [contractPdfUrl, setContractPdfUrl] = useState(null);
    const [showPdfPopup, setShowPdfPopup] = useState(false);
    const [pdfUrl, setPdfUrl] = useState(null);
    const [nafathApproved, setNafathApproved] = useState(false);
    const [submissionSuccess, setSubmissionSuccess] = useState(false); // NEW: Track submission success

    const { t } = useTranslation(['joinAsInvestor']);
    const location = useLocation()
    const [lang, setLang] = useState((new URLSearchParams(location.search)).get('lang')??'ar')



    useEffect(()=>{
        const lan = (new URLSearchParams(location.search)).get('lang')
        if(lan)setLang(lan)
    },[location.search])

    useEffect(()=>{
        document.getElementsByTagName('html')[0].style.direction = lang =='ar' ? 'rtl' :'ltr';
        document.getElementsByTagName('title')[0].innerHTML = lang == 'ar' ? 'التسجيل كمستثمر': 'join as investor'
    },[lang])

    const [formData, setFormData] = useState({
        first_name: "",
        father_name: "",
        grandfather_name: "",
        family_name: "",
        national_id: "",
        birth_date: "",
        phone: "",
        email: "",
        region: "",
        national_address_email: "",
        bank_name: "",
        iban: "",
        amount: ""
    });

    async function fillContractWithClientData() {
        setLoading(true);
        setErrors({});
        try {
            const form = new FormData();
            Object.entries(formData).forEach(([key, value]) => {
                form.append(key, value);
            });

            const response = await fetch('/api/v1/investor/contract-pdf?pdf=1', {
                method: 'POST',
                body: form
            });

            if (!response.ok) throw new Error('Failed to fetch contract PDF');
            const blob = await response.blob();
            const url = URL.createObjectURL(blob);
            setContractPdfUrl(url);
            setShowContractPopup(true);
            setLoading(false);
        } catch (e) {
            setErrors(prev => ({
                ...prev,
                contractPdf: 'حدث خطأ أثناء تحميل ملف العقد'
            }));
            setLoading(false);
        }
    }

    async function openPdfDraft() {
        setLoading(true);
        setErrors({});
        try {
            const form = new FormData();
            Object.entries(formData).forEach(([key, value]) => {
                form.append(key, value);
            });

            const response = await fetch('/api/v1/investor/contract-pdf?pdf=1', {
                method: 'POST',
                body: form
            });

            if (!response.ok) throw new Error('Failed to fetch contract PDF');
            const blob = await response.blob();
            const url = URL.createObjectURL(blob);
            setPdfUrl(url);
            setShowPdfPopup(true);
        } catch (e) {
            setErrors(prev => ({
                ...prev,
                contractPdf: 'حدث خطأ أثناء تحميل ملف العقد PDF'
            }));
        } finally {
            setLoading(false);
        }
    }

    const [isAgreed, setIsAgreed] = useState(false);
    const [errors, setErrors] = useState({});
    const [loading , setLoading] = useState(false)
    const [confirmPassword, setConfirmPassword] = useState()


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

        if (!formData.first_name) {
            newErrors.first_name = t('store_name_required');
            isValid = false;
        }
        if (!formData.father_name) {
            newErrors.father_name = t('father_name') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.grandfather_name) {
            newErrors.grandfather_name = t('grandfather_name') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.family_name) {
            newErrors.family_name = t('family_name') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.national_id) {
            newErrors.national_id = t('national_id') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.birth_date) {
            newErrors.birth_date = t('birth_date') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.phone) {
            newErrors.phone = t('phone_number') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.email) {
            newErrors.email = t('email') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.region) {
            newErrors.region = t('region') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.national_address_email) {
            newErrors.national_address_email = t('national_address_email') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.bank_name) {
            newErrors.bank_name = t('bank_name') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.iban) {
            newErrors.iban = t('iban') + ' ' + t('store_name_required');
            isValid = false;
        }
        if (!formData.amount) {
            newErrors.amount = t('amount') + ' ' + t('store_name_required');
            isValid = false;
        }
        if(formData.password != confirmPassword){
            newErrors.confirmPassword = t('passored-isnt-identical');
            isValid = false;
        }
        if (!isAgreed) {
            newErrors.isAgreed = t('agree_terms_alert') || 'You must agree to the terms and conditions';
            isValid = false;
        }

        setErrors(newErrors);
        return isValid;
    };

    const getFormData = (data)=>{
        const newForm = new FormData();

        Object.keys(data).forEach((key) => {
            if (data[key]) {
                newForm.append(key,data[key])
            }
        });

        return newForm
    }

    const handleSubmit = (e) => {
        e.preventDefault();

        if (!isAgreed) {
            alert(t('agree_terms_alert'));
            return;
        }

        if (validateForm()) {
            try {
                setLoading(true)
                axios.post('/api/v1/investor/register', getFormData(formData) ,{ headers: {'Content-Type': 'multipart/form-data','X-LANG':lang}})
                .then(response=>{
                    if(response.data.errors)response.data.errors.forEach(ee=>setErrors((pe)=>({...pe,[ee.code]:ee.message})))
                    else handleReset();
                }).finally((a)=>setLoading(false))
            } catch (error) {
                setLoading(false)
                 throw error;
            }
        }
    };

    const handleReset = () => {
        setFormData({
            first_name: "",
            father_name: "",
            grandfather_name: "",
            family_name: "",
            national_id: "",
            birth_date: "",
            phone: "",
            email: "",
            region: "",
            national_address_email: "",
            bank_name: "",
            iban: "",
            amount: ""
        });
        setErrors({});
        setIsAgreed(false);
    };

    const initiateNafath = async () => {
        if (!validateForm()) return;
        setLoading(true);
        setErrors({});
        try {
            const response = await axios.post('/api/v1/investor/nafath/initiate', {
                national_id: formData.national_id,
                is_refresh: nfathCode ? true : false
            }, {
                headers: {
                    'Content-Type': 'application/json',
                    'X-LANG': lang
                }
            });
            const data = response.data;
            if (data.status === "sent" && data.external_response && data.external_response?.[0].error == "Success" && data.external_response?.[0].random) {
                setNfathCode(data.external_response?.[0].random);
                setAuthenticated(true);
            } else {
                setErrors(prev => ({
                    ...prev,
                    nafathInitiation: data.message || 'Nafath initiation failed'
                }));
                setAuthenticated(false);
            }
        } catch (e) {
            if (e.response && e.response.data && e.response.data.errors) {
                setErrors(prev => ({
                    ...prev,
                        nafathInitiation: e.response.data.message
                }));
            } else {
                setErrors(prev => ({
                    ...prev,
                    nafathInitiation: 'Nafath initiation failed'
                }));
            }
            setAuthenticated(false);
        }
        setLoading(false);
    };

    const checkNafathStatus = async () => {
        setErrors({});
        try {
            const response = await axios.post('/api/v1/investor/nafath/checkStatus', {
                national_id: formData.national_id
            }, {
                headers: {
                    'Content-Type': 'application/json',
                    'X-LANG': lang
                }
            });
            const data = response.data;
            console.log(data);
            if(response.status==404){
                setNfathCode(null);
                setErrors(prev => ({
                    ...prev,
                    nafathInitiation: data.message || 'Nafath request not found'
                }))
            }
            if (data.status === "approved") {
                setShowNafathPopup(false);
                setNafathSigned(true);
                setNafathApproved(true); // NEW: Set approval flag
                setNfathCode(null)
            }
            return data.status;
        } catch (e) {
            setErrors(prev => ({
                ...prev,
                nafathInitiation: e.response.data.message
            }));
            return null;
        }
    };

    
    // NEW: Function to handle final submission after Nafath approval
    const handleFinalSubmit = async () => {
        setLoading(true);
        try {
            const response = await axios.post('/api/v1/investor/register', getFormData(formData), { 
                headers: {
                    'Content-Type': 'multipart/form-data',
                    'X-LANG': lang
                }
            });
            
            if (response.data.errors) {
                response.data.errors.forEach(ee => 
                    setErrors((pe) => ({...pe, [ee.code]: ee.message}))
                );
            } else {
                setSubmissionSuccess(true); // NEW: Set success state
                handleReset();
                setShowContractPopup(false);
                
                // NEW: Auto-hide success message after 5 seconds
                setTimeout(() => {
                    setSubmissionSuccess(false);
                }, 5000);
            }
        } catch (error) {
            setErrors(prev => ({
                ...prev,
                submit: 'Submission failed. Please try again.'
            }));
        } finally {
            setLoading(false);
        }
    };


    useEffect(() => {
        let intervalId;
        if (nfathCode && !nafathSigned && formData.national_id) {
            setShowNafathPopup(true);
            intervalId = setInterval(async () => {
                try {
                    const status = await checkNafathStatus();
                    if (status === "approved") {
                        setShowNafathPopup(false);
                        setNafathSigned(true);
                        clearInterval(intervalId);
                    }
                } catch (e) {
                    setErrors(prev => ({
                        ...prev,
                        nafath: 'Nafath status check failed'
                    }));
                    clearInterval(intervalId);
                }
            }, 5000);
            setNafathInterval(intervalId);
        }
        return () => {
            if (intervalId) clearInterval(intervalId);
        };
    }, [nfathCode, nafathSigned]);

    useEffect(() => {
        return () => {
            if (nafathInterval) clearInterval(nafathInterval);
        };
    }, [nafathInterval]);

    useEffect(() => {
        if (errors.nafathInitiation) {
            const timer = setTimeout(() => {
                setErrors(prev => ({ ...prev, nafathInitiation: undefined }));
            }, 5000);
            return () => clearTimeout(timer);
        }
    }, [errors.nafathInitiation]);

    return (
        <section className="join-as-driver">
                {/* NEW: Success message */}
            {submissionSuccess && (
                <div style={{
                    position: 'fixed',
                    top: 30,
                    left: '50%',
                    transform: 'translateX(-50%)',
                    zIndex: 999999,
                    background: '#4caf50',
                    color: 'white',
                    border: '1px solid #4caf50',
                    borderRadius: '8px',
                    padding: '12px 24px',
                    fontWeight: 600,
                    fontSize: '1rem',
                    boxShadow: '0 2px 8px rgba(0,0,0,0.08)'
                }}>
                    {lang === 'ar' ? 'تم التسجيل بنجاح! سيتم التواصل معكم من قبل فريق شلة، شكراً لثقتكم.' : 'Registration successful! Our team will contact you soon. Thank you for your trust.'}
                </div>
            )}
            
            {errors.nafathInitiation && (
                <div style={{
                    position: 'fixed',
                    top: 30,
                    left: '50%',
                    transform: 'translateX(-50%)',
                    zIndex: 999999,
                    background: '#ffeaea',
                    color: '#d32f2f',
                    border: '1px solid #f5c2c7',
                    borderRadius: '8px',
                    padding: '12px 24px',
                    fontWeight: 600,
                    fontSize: '1rem',
                    boxShadow: '0 2px 8px rgba(0,0,0,0.08)'
                }}>
                    {errors.nafathInitiation}
                </div>
            )}
            {errors.nafathInitiation && (
                <div style={{
                    position: 'fixed',
                    top: 30,
                    left: '50%',
                    transform: 'translateX(-50%)',
                    zIndex: 999999,
                    background: '#ffeaea',
                    color: '#d32f2f',
                    border: '1px solid #f5c2c7',
                    borderRadius: '8px',
                    padding: '12px 24px',
                    fontWeight: 600,
                    fontSize: '1rem',
                    boxShadow: '0 2px 8px rgba(0,0,0,0.08)'
                }}>
                    {errors.nafathInitiation}
                </div>
            )}
            {loading ? (
                <div className='position-fixed w-100 h-100 top-0 start-0 d-flex flex-column'
                    style={{
                        background:'rgba(255,255,255,0.8)',
                        zIndex: 99999
                    }}>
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
            ) : null}
            {showContractPopup && (
                <div style={{
                    position: 'fixed',
                    top: 0, left: 0, right: 0, bottom: 0,
                    background: 'rgba(0,0,0,0.4)',
                    zIndex: 3000,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center'
                }}>
                    <div style={{
                        background: '#fff',
                        borderRadius: 12,
                        padding: '1.5rem 1.5rem 1rem 1.5rem',
                        boxShadow: '0 2px 16px rgba(0,0,0,0.15)',
                        minWidth: 350,
                        maxWidth: 800,
                        width: '90vw',
                        maxHeight: '90vh',
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        position: 'relative'
                    }}>
                        {nfathCode ? (
                            <>
                                <h3 style={{color:'#388e3c', marginBottom: 16}}>{lang === 'ar' ? 'رمز النفاذ' : 'Nafath Code'}</h3>
                                <div style={{
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                    marginBottom: 12
                                }}>
                                    <span style={{
                                        display: 'inline-flex',
                                        alignItems: 'center',
                                        justifyContent: 'center',
                                        width: 80,
                                        height: 80,
                                        borderRadius: '50%',
                                        border: '3px solid #388e3c',
                                        background: '#f7faf7',
                                        fontSize: 32,
                                        fontWeight: 'bold',
                                        letterSpacing: 4,
                                        color: '#222'
                                    }}>
                                        {nfathCode}
                                    </span>
                                </div>
                                <div style={{color:'#888', fontSize:15, marginBottom: 8}}>
                                    {lang === 'ar' ? 'يرجى إدخال رمز النفاذ في تطبيق نفاذ للموافقة.' : 'Please enter the Nafath code in the Nafath app to approve.'}
                                </div>
                                <div style={{display: 'flex', gap: 12, marginBottom: 8}}>
                                    <button
                                        type="button"
                                        className="btn btn-outline-danger"
                                        style={{minWidth: 100}}
                                        onClick={() => {
                                            setShowContractPopup(false);
                                            setNfathCode(null);
                                        }}
                                    >
                                        {lang === 'ar' ? 'إلغاء' : 'Cancel'}
                                    </button>
                                </div>
                            </>
                        ) : nafathApproved ? ( // NEW: Show different UI after approval
                            <>
                                <h3 style={{color:'#388e3c', marginBottom: 16}}>{lang === 'ar' ? 'تمت الموافقة من نفاذ' : 'Nafath Approved'}</h3>
                                <div style={{color:'#888', fontSize:15, marginBottom: 16, textAlign: 'center'}}>
                                    {lang === 'ar' ? 'تمت الموافقة على طلبك من خلال نفاذ. يمكنك الآن التوقيع ومتابعة التسجيل.' : 'Your request has been approved by Nafath. You can now sign and continue registration.'}
                                </div>
                                <div style={{
                                    width: '100%',
                                    height: '50vh',
                                    maxHeight: 400,
                                    marginBottom: 16,
                                    border: '2px solid #388e3c',
                                    borderRadius: 12,
                                    overflow: 'auto',
                                    background: '#fafafa'
                                }}>
                                    {contractPdfUrl ? (
                                        <embed
                                            src={contractPdfUrl}
                                            type="application/pdf"
                                            width="100%"
                                            height="100%"
                                            style={{ border: 'none', borderRadius: 8 }}
                                        />
                                    ) : (
                                        <div style={{textAlign: 'center', padding: '2rem'}}>{lang === 'ar' ? 'جاري تحميل العقد...' : 'Loading contract...'}</div>
                                    )}
                                </div>
                                <div style={{display: 'flex', gap: 12}}>
                                    <button
                                        type="button"
                                        className="btn btn-outline-secondary"
                                        style={{minWidth: 120}}
                                        onClick={() => {
                                            setShowContractPopup(false);
                                        }}
                                    >
                                        {lang === 'ar' ? 'مراجعة لاحقاً' : 'Review Later'}
                                    </button>
                                    <button
                                        type="button"
                                        className="btn btn-success"
                                        style={{minWidth: 120}}
                                        onClick={handleFinalSubmit}
                                        disabled={loading}
                                    >
                                        {loading ? (lang === 'ar' ? 'جاري التوقيع...' : 'Signing...') : (lang === 'ar' ? 'التوقيع والمتابعة' : 'Sign and Continue')}
                                    </button>
                                </div>
                            </>
                        ) : (
                            <>
                                <div style={{width: '100%', display: 'flex', justifyContent: 'center', gap: 12, marginBottom: 16}}>
                                    {(() => {
                                        let isValid = true;
                                        if (
                                            !formData.first_name ||
                                            !formData.father_name ||
                                            !formData.grandfather_name ||
                                            !formData.family_name ||
                                            !formData.national_id ||
                                            !formData.birth_date ||
                                            !formData.phone ||
                                            !formData.email ||
                                            !formData.region ||
                                            !formData.national_address_email ||
                                            !formData.bank_name ||
                                            !formData.iban ||
                                            !formData.amount
                                        ) {
                                            isValid = false;
                                        }
                                        if (isValid) {
                                            return (
                                                <>
                                                    <button
                                                        type="button"
                                                        className="btn btn-submit"
                                                        style={{minWidth: 120}}
                                                        onClick={initiateNafath}
                                                    >
                                                        {lang === 'ar' ? 'توثيق عبر نفاذ' : 'Nafath Authenticate'}
                                                    </button>
                                                    <button
                                                        type="button"
                                                        className="btn btn-outline-danger"
                                                        style={{minWidth: 120}}
                                                        onClick={() => {
                                                            setShowContractPopup(false);
                                                        }}
                                                    >
                                                        {lang === 'ar' ? 'تعديل البيانات' : 'Edit Data'}
                                                    </button>
                                                </>
                                            );
                                        } else {
                                            return (
                                                <button
                                                    type="button"
                                                    className="btn btn-outline-danger"
                                                    style={{minWidth: 120}}
                                                    onClick={() => {
                                                        setShowContractPopup(false);
                                                    }}
                                                >
                                                    {lang === 'ar' ? 'يرجى استكمال البيانات' : 'Please complete the data'}
                                                </button>
                                            );
                                        }
                                    })()}
                                </div>
                                <div style={{
                                    width: '100%',
                                    height: '70vh',
                                    maxHeight: 600,
                                    marginBottom: 12,
                                    border: '2px solid #388e3c',
                                    borderRadius: 12,
                                    overflow: 'auto',
                                    background: '#fafafa',
                                    display: 'flex',
                                    alignItems: 'center',
                                    justifyContent: 'center',
                                    boxShadow: '0 2px 12px rgba(56,142,60,0.08)'
                                }}>
                                    {contractPdfUrl ? (
                                        <embed
                                            src={contractPdfUrl}
                                            type="application/pdf"
                                            width="100%"
                                            height="100%"
                                            style={{ border: 'none', borderRadius: 8 }}
                                        />
                                    ) : (
                                        <div style={{textAlign: 'center', padding: '2rem'}}>{lang === 'ar' ? 'جاري تحميل العقد...' : 'Loading contract...'}</div>
                                    )}
                                </div>
                            </>
                        )}
                    </div>
                </div>
            )}
            {showPdfPopup && (
                <div style={{
                    position: 'fixed',
                    top: 0, left: 0, right: 0, bottom: 0,
                    background: 'rgba(0,0,0,0.4)',
                    zIndex: 4000,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center'
                }}>
                    <div style={{
                        background: '#fff',
                        borderRadius: 12,
                        padding: '1.5rem 1.5rem 1rem 1.5rem',
                        boxShadow: '0 2px 16px rgba(0,0,0,0.15)',
                        minWidth: 350,
                        maxWidth: 900,
                        width: '95vw',
                        maxHeight: '90vh',
                        display: 'flex',
                        flexDirection: 'column',
                        alignItems: 'center',
                        position: 'relative'
                    }}>
                        <button
                            type="button"
                            className="btn btn-outline-danger"
                            style={{ minWidth: 80}}
                            onClick={() => {
                                setShowPdfPopup(false);
                                if (pdfUrl) {
                                    URL.revokeObjectURL(pdfUrl);
                                    setPdfUrl(null);
                                }
                            }}
                        >
                            {t('close')}
                        </button>
                        {pdfUrl ? (
                            <embed
                                src={pdfUrl}
                                type="application/pdf"
                                width="100%"
                                height="600px"
                                style={{border: 'none', borderRadius: 8, marginTop: 20}}
                            />
                        ) : (
                            <div style={{textAlign: 'center', padding: '2rem'}}>جارٍ تحميل ملف العقد...</div>
                        )}
                    </div>
                </div>
            )}
            <Header />
            <div className="join-as-driver-container">
                <div className="join-as-inv-content">
                    <div className='overflow-hidden' style={{ top:'0px', borderRadius:'20px' }}>
                        <MySlider items={data?.[1].PageItems?.[0].value}/>
                    </div>
                </div>
                <div className="join-as-driver-main-content">
                    <div className="join-as-driver-form-title">
                        <h1>{lang=='ar' ? 'التسجيل كمستثمر' : 'Join as Investor'}</h1>
                    </div>
                    <div style={{
                        width: 'auto',
                        textAlign: lang=='ar'?'right':'left',
                        margin: '2rem 0 2rem 0',
                        padding: '0.5rem 0 0.5rem 0'
                    }}>
                        <a
                            href="#"
                            style={{
                                color: '#388e3c',
                                fontWeight: 600,
                                textDecoration: 'underline',
                                cursor: 'pointer',
                                fontSize: 16,
                                padding: '12px 32px',
                                borderRadius: 10,
                                border: '1.5px solid #388e3c',
                                background: '#f7faf7',
                                display: 'inline-block',
                                boxShadow: '0 2px 8px rgba(56,142,60,0.08)',
                                margin: '0.5rem 0'
                            }}
                            onClick={e => {
                                e.preventDefault();
                                openPdfDraft();
                            }}
                        >
                        {lang === 'ar' ? 'تحميل مسودة العقد' : 'Download Contract Draft'}
                        </a>
                    </div>
                    <div className="join-as-driver-form">
                        <form className="main-form" onSubmit={handleSubmit}>
                            <div className="main-form-description">
                                <p>{t('investor_info')}</p>
                            </div>
                            <div className="form-fields">
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label>{t('first_name')}</label>
                                        <input
                                            type="text"
                                            name="first_name"
                                            value={formData.first_name}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('first_name')}
                                        />
                                        {errors.first_name && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.first_name}</div>}
                                    </div>
                                    <div className="field-group-name">
                                        <label>{t('father_name')}</label>
                                        <input
                                            type="text"
                                            name="father_name"
                                            value={formData.father_name}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('father_name')}
                                        />
                                        {errors.father_name && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.father_name}</div>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label>{t('grandfather_name')}</label>
                                        <input
                                            type="text"
                                            name="grandfather_name"
                                            value={formData.grandfather_name}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('grandfather_name')}
                                        />
                                        {errors.grandfather_name && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.grandfather_name}</div>}
                                    </div>
                                    <div className="field-group-name">
                                        <label>{t('family_name')}</label>
                                        <input
                                            type="text"
                                            name="family_name"
                                            value={formData.family_name}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('family_name')}
                                        />
                                        {errors.family_name && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.family_name}</div>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label>{t('national_id')}</label>
                                        <input
                                            type="text"
                                            name="national_id"
                                            value={formData.national_id}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('national_id')}
                                        />
                                        {errors.national_id && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.national_id}</div>}
                                    </div>
                                    <div className="field-group-name">
                                        <label>{t('birth_date')}</label>
                                        <input
                                            type="date"
                                            name="birth_date"
                                            value={formData.birth_date}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('birth_date')}
                                            dir={lang === 'ar' ? 'rtl' : 'ltr'}
                                        />
                                        {errors.birth_date && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.birth_date}</div>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label>{t('phone_number')}</label>
                                        <PhoneInput
                                            className="input-field"
                                            name="phone"
                                            value={formData.phone}
                                            onChange={MobileInputValueChanged}
                                            required={true}
                                            placeholder={t('phone_number')}
                                        />
                                        {errors.phone && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.phone}</div>}
                                    </div>
                                    <div className="field-group-name">
                                        <label>{t('email')}</label>
                                        <input
                                            type="email"
                                            name="email"
                                            value={formData.email}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('email')}
                                        />
                                        {errors.email && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.email}</div>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label>{t('region')}</label>
                                        <input
                                            type="text"
                                            name="region"
                                            value={formData.region}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('region')}
                                        />
                                        {errors.region && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.region}</div>}
                                    </div>
                                    <div className="field-group-name">
                                        <label>{t('national_address_email')}</label>
                                        <input
                                            type="email"
                                            name="national_address_email"
                                            value={formData.national_address_email}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('national_address_email')}
                                        />
                                        {errors.national_address_email && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.national_address_email}</div>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name">
                                        <label>{t('bank_name')}</label>
                                        <input
                                            type="text"
                                            name="bank_name"
                                            value={formData.bank_name}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('bank_name')}
                                        />
                                        {errors.bank_name && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.bank_name}</div>}
                                    </div>
                                    <div className="field-group-name">
                                        <label>{t('iban')}</label>
                                        <input
                                            type="text"
                                            name="iban"
                                            value={formData.iban}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('iban')}
                                        />
                                        {errors.iban && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.iban}</div>}
                                    </div>
                                </div>
                                <div className="field-group-items">
                                    <div className="field-group-name" style={{width: '100%'}}>
                                        <label>{t('amount')}</label>
                                        <input
                                            type="number"
                                            name="amount"
                                            value={formData.amount}
                                            onChange={handleChange}
                                            className="input-field"
                                            required
                                            placeholder={t('amount')}
                                        />
                                        {errors.amount && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.amount}</div>}
                                    </div>
                                </div>
                                <div>
                                    <div className="form-agreement">
                                        <input type="checkbox" id="terms" name="terms" checked={isAgreed} onChange={(e) => setIsAgreed(e.target.checked)} />
                                        <label htmlFor="terms" className='px-2'> {t('agree_to')} <span>{t('terms_conditions')}</span></label>
                                        {errors.isAgreed && <div style={{color:'#d32f2f', fontSize:'0.9em', marginTop:2}}>{errors.isAgreed}</div>}
                                    </div>
                                    <div className="form-actions" style={{display: 'flex', gap: '1rem', alignItems: 'center'}}>
                                        {!nafathSigned ? (
                                            <>
                                                <button
                                                    type="button"
                                                    className="btn btn-outline-success"
                                                    style={{
                                                        minWidth: 120,
                                                        padding: '10px 24px',
                                                        fontWeight: 600,
                                                        fontSize: '1rem',
                                                        borderRadius: '8px',
                                                        background: '#fff',
                                                        color: '#388e3c',
                                                        border: '2px solid #388e3c',
                                                        boxShadow: '0 1px 4px rgba(0,0,0,0.08)',
                                                        transition: 'background 0.2s, color 0.2s'
                                                    }}
                                                    onClick={fillContractWithClientData}
                                                >
                                                    {t('view_contract') || 'عرض العقد'}
                                                </button>
                                            </>
                                        ) : (
                                            <button
                                                type="submit"
                                                className="btn btn-submit"
                                                disabled={!isAgreed}
                                                style={{
                                                    minWidth: 120,
                                                    padding: '10px 24px',
                                                    fontWeight: 600,
                                                    fontSize: '1rem',
                                                    borderRadius: '8px',
                                                    background: '#388e3c',
                                                    color: '#fff',
                                                    border: 'none',
                                                    boxShadow: '0 1px 4px rgba(0,0,0,0.08)',
                                                    transition: 'background 0.2s'
                                                }}
                                            >
                                                {t('submit')}
                                            </button>
                                        )}
                                    </div>
                                </div>
                            </div>
                        </form>
                    </div>
                </div>
                <Benefits
                    title={lang=='ar'?(data?.[1].PageItems?.find(i=>i.key_en=='benefits \"subtitle\"').value):(data?.[1].PageItems?.find(i=>i.key_en=='benefits \"subtitle\"').value_en)}
                    img={data?.[1].PageItems?.find(i=>i.key_en=='benefits image').value}
                    cards={data?.[1].PageItems?.find(i=>i.key_en=='benefits list').value}
                />
                <GetApp data={data?.[0]}/>
                <Footer />
                <ScrollToTop />
            </div>
        </section>
    );
}

const Benefits = ({title, img, cards}) => {
    const { t } = useTranslation(['joinAsInvestor']);
    const [lang, setLang] = useState('ar')
    const location = useLocation()
    useEffect(()=>{
        const lan = (new URLSearchParams(location.search)).get('lang')
        if(lan)setLang(lan)
    },[location.search])

    return(
        <div className="driver-benefits">
            <div className="benefits-title text-center">
                <h2 className="py-lg-5 py-md-4 py-3">{title}</h2>
                <div className="imageinvestment">
                    <img src={img} alt={t('investment_image')}/>
                </div>
            </div>
            <div className="row w-100 py-3">
                {
                    cards.cards?.map((item,index)=>(
                        <div className='col-12 col-md-6 p-3' key={index}>
                            <div className={`benefit-item ${index%2?'left':'right'}`}>
                                <img src={item.img} alt={lang == 'ar' ? item.title:item.title_en} loading='lazy' />
                                <div className='benefit-item-description'>
                                    <h3>{lang == 'ar' ? item.title:item.title_en}</h3>
                                    <p>{lang == 'ar' ? item.description:item.description_en}</p>
                                </div>
                            </div>
                        </div>
                    ))
                }
            </div>
        </div>
    )
}
export default JoinAsInvestor;
