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

const PrivacyPolicy = ({pageData}) => {
    const { t } = useTranslation(['privacyPolicy']);
    const [data, setData] = useState(pageData);
    const location = useLocation();
    const [lang, setLang] = useState((new URLSearchParams(location.search)).get('lang')??'ar');

    const [loading , setLoading] = useState(false)
    const [content, setContent] = useState("")

    useEffect(() => {
        const lan = (new URLSearchParams(location.search)).get('lang');
        if(lan) setLang(lan);
    }, [location.search]);

    useEffect(()=>{
            document.getElementsByTagName('html')[0].style.direction = lang =='ar' ? 'rtl' :'ltr';
            document.getElementsByTagName('title')[0].innerHTML = lang == 'ar' ? 'سياسة الخصوصة': 'privacy policy'
    },[lang])

    useEffect(()=>{
        setLoading(true)
        axios.get("/api/v1/privacy-policy",{headers:{'X-localization':lang}})
        .then(response=>{
                setContent(response.data)
                setLoading(false)
            }
        ).finally(a=>setLoading(false))
    },[lang])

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
                <div className="join-as-driver-main-content" style={{ paddingTop:'78px' }}>
                    <div className="join-as-driver-form-title d-flex justify-content-center border-bottom w-100">
                        <h4 className='px-3 my-auto'>{t('title')}</h4>
                        <img className='my-auto' src="./public/img/item-1.png" width={50} height={50}/>
                    </div>
                    <div style={{ minHeight:'400px' }} dangerouslySetInnerHTML={{ __html:content??'' }}>

                    </div>
                    {/* <div className="">
                        <div className='pb-3'>{t('intro')}</div>
                        <div className='pb-3'>{t('declarationStructure')}</div>
                        <div className='pb-3'>
                            {t('points.dataAccuracy')}<br/>
                            {t('points.inquiryPermission')}
                        </div>
                        <div className='pb-3'>{t('points.customerDefinition')}</div>
                        <div className='pb-3'>{t('points.legalCompliance')}</div>
                        <div className='pb-3'>{t('points.accountCreation')}</div>
                        <div className='pb-3'>{t('points.informationDisclosure')}</div>
                        <div className='pb-3'>
                            {t('legalAspects')}<br/>
                            {t('points.dataProtection')}<br/>
                            {t('points.informedConsent')}<br/>
                            {t('points.transparency')}<br/>
                            {t('points.cybersecurity')}
                        </div>
                        <div className='pb-3'>
                            {t('ethicalAspects')}<br/>
                            {t('points.privacyRespect')}<br/>
                            {t('points.socialResponsibility')}<br/>
                            {t('points.trust')}
                        </div>
                    </div> */}
                </div>
                {data && <GetApp data={data?.[0]?.PageItems?.[3]}/>}
                <Footer />
                <ScrollToTop />
            </div>
        </section>
    )
}

export default PrivacyPolicy;
