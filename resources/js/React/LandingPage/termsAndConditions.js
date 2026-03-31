import {React, useState, useEffect} from 'react';
import Header from '../Utitlities/Header.js';
import Footer from '../Utitlities/Footer.js';
import GetApp from '../Utitlities/GetApp.js';
import ScrollToTop from '../Utitlities/ScrollToTop.js';
import { useTranslation } from 'react-i18next';
import { useLocation } from 'react-router-dom';
import { Watch } from 'react-loader-spinner';

const TermsAndConditions = ({pageData}) => {
    const { t } = useTranslation(['termsAndConditions']);
    const [data, setData] = useState(pageData);

    const location = useLocation()
    const [lang, setLang] = useState((new URLSearchParams(window.location.search)).get('lang')??'ar');
    const [loading , setLoading] = useState(false)
    const [content, setContent] = useState("")

    useEffect(() => {
        const lan = (new URLSearchParams(location.search)).get('lang');
        if(lan) setLang(lan);
    }, [location.search]);

    useEffect(()=>{
            document.getElementsByTagName('html')[0].style.direction = lang =='ar' ? 'rtl' :'ltr';
            document.getElementsByTagName('title')[0].innerHTML = lang == 'ar' ? 'الشروط و الاحكام': 'terms and conditions'
    },[lang])

    useEffect(()=>{
        setLoading(true)
        axios.get( "/api/v1/terms-and-conditions",{headers:{'X-localization':lang}})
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

                        <div className='pb-3'>{t('definitions.shlahl')}</div>
                        <div className='pb-3'>{t('definitions.services')}</div>
                        <div className='pb-3'>{t('definitions.customer')}</div>

                        <div className='main-form-description2 border-0'>
                            <p className='border-0'>{t('basicRequirement.title')}</p>
                        </div>
                        <div className='pb-3'>{t('basicRequirement.description')}</div>
                        <div className='pb-3'>{t('basicRequirement.consentPrinciple')}</div>
                        <div className='pb-3'>{t('basicRequirement.rejection')}</div>

                        <div className='pb-3'>{t('kyc.description')}</div>
                        <div className='pb-3'>{t('kyc.compliance')}</div>

                        <div className='pb-3'>{t('customerResponsibilities.reading')}</div>
                        <div className='pb-3'>{t('customerResponsibilities.acceptance')}</div>
                        <div className='pb-3'>{t('customerResponsibilities.accurateInfo')}</div>

                        <div className='pb-3'>{t('language')}</div>
                        <div className='pb-3'>{t('updates')}</div>
                        <div className='pb-3'>{t('conclusion')}</div>
                    </div> */}
                </div>
                {data && <GetApp data={data?.[0]?.PageItems?.[3]}/>}
                <Footer />
                <ScrollToTop />
            </div>
        </section>
    );
}

export default TermsAndConditions;
