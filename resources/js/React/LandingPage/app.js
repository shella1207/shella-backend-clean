import {React , useState , useEffect, useRef} from 'react';
import Header from '../Utitlities/Header.js'
import Footer from '../Utitlities/Footer.js'
import GetApp from '../Utitlities/GetApp.js';
import ScrollToTop from '../Utitlities/ScrollToTop.js';
import { Watch } from 'react-loader-spinner';
import MySlider from '../Utitlities/MySlider.js';
import { useTranslation } from 'react-i18next';
import { useLocation } from 'react-router-dom';

const LandingPage = ({pageData}) => {
    const [data, setData] = useState(pageData);
    const { t } = useTranslation([ 'landing']);
    const location = useLocation();
    const [lang, setLang] = useState((new URLSearchParams(location.search)).get('lang')??'ar');

    useEffect(() => {
        const lan = (new URLSearchParams(location.search)).get('lang');
        if(lan) setLang(lan);
    }, [location.search]);


    useEffect(()=>{
            document.getElementById('html').style.direction = lang =='ar' ? 'rtl' :'ltr';
            document.getElementById('title').innerHTML = lang == 'ar' ? 'شلة فوود' : 'Shella Food App'
    },[lang])
    return (
        <section className='App-container'>
            <Header />
            <div className={"bigcontainer"}>
                {data ? (
                    <Page data={data}/>
                ) : (
                    <div className="d-flex m-auto">
                        <Watch
                            visible={true}
                            height="80"
                            width="80"
                            radius="48"
                            color="#4fa94d"
                            ariaLabel="watch-loading"
                            wrapperStyle={{}}
                            wrapperClass="m-auto w-100 h-100"
                        />
                    </div>
                )}
            </div>
        </section>
    );
};

function Page({data}){
    return (
        <>
            <Hero images={data?.PageItems?.[0]} title={data?.PageItems?.[1]} description={data?.PageItems?.[2]} />
            <AppDownload data={data.PageItems?.[3]} />
            <Qaydha data={data.PageItems?.[4]} />
            <RegisterContainer data={data.PageItems?.[5]} />
            <GetApp data={data.PageItems?.[3]}/>
            <Footer data={data.PageItems?.[6]}/>
            <ScrollToTop />
        </>
    );
}

function Hero({images, title, description}) {
    const { t } = useTranslation([ 'landing']);
    const location = useLocation();
    const [lang, setLang] = useState('ar');

    const browsRef = useRef(null)

    useEffect(() => {
        const lan = (new URLSearchParams(location.search)).get('lang');
        if(lan) setLang(lan);
    }, [location.search]);

    return (
        <section className="hero-section">
            <div className=' overflow-hidden' style={{ top:'0', borderRadius:'10px' }}>
                <MySlider items={images.value}/>
            </div>
             <div className="m-auto position-absolute w-100 h-50 d-flex flex-column justify-content-center" style={{ top:'25%' }}>
                <div>
                    <div className="hero-title">
                        <h1 dangerouslySetInnerHTML={{
                            __html: lang === 'ar'
                                ?
                                (title?.value?.replace(t('shl'), `<span>${t('shl')}</span>`))
                                :
                                (title?.value_en?.replace(t('shl'), `<span>${t('shl')}</span>`))
                        }} />
                        <h2>
                            {lang === 'ar' ? description?.value : description?.value_en}
                        </h2>
                    </div>
                    <button className="slide-up" aria-label={t("browse_now")} onClick={()=>browsRef?.current?.click()}>
                        {t("browse_now")}
                        <a ref={browsRef} href='#register'></a>
                    </button>
                </div>
            </div>
        </section>
    );
}

function AppDownload({data}) {
    const { t } = useTranslation(['landing']);

    const location = useLocation();
    const [lang, setLang] = useState('ar');

    useEffect(() => {
        const lan = (new URLSearchParams(location.search)).get('lang');
        if(lan) setLang(lan);
    }, [location.search]);

    return (
        <section className="underhero slideUp my-2" aria-labelledby="app-download-title">
            <div className="under-hero-container">
                <div className="under-hero-right">
                    <h2 id="app-download-title">{lang == 'ar' ? (data?.value?.items?.find(i=>i.key_en=='title').value):(data?.value?.items?.find(i=>i.key_en=='title')?.value_en)}</h2>
                    <h3>{lang == 'ar' ?(data?.value?.items?.find(i=>i.key_en=='description').value):(data?.value?.items?.find(i=>i.key_en=='description')?.value_en)}</h3>
                    <div className="under-hero-right-links">
                        <a
                            href={data?.value?.items?.find(i=>i.key_en=='App Store url').value}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label={t('download_from_app_store')}
                        >
                            <img src="/public/img/Badge1.webp" style={{ objectFit:'contain' }} alt={t('download_from_app_store')} loading="lazy" />
                        </a>
                        <a
                            href={data?.value?.items?.find(i=>i.key_en=='Google play url').value}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label={t('download_from_play_store')}
                        >
                            <img src="/public/img/Badge2.webp" style={{ objectFit:'contain' }} alt={t('download_from_play_store')} loading="lazy" />
                        </a>
                        <a
                            href={data?.value?.items?.find(i=>i.key_en=='App Gallery url').value}
                            target="_blank"
                            rel="noopener noreferrer"
                            aria-label={t('download_from_app_gallery')}
                        >
                            <img src="/public/img/Badge3.webp" style={{ objectFit:'contain' }} alt={t('download_from_app_gallery')} loading="lazy" />
                        </a>
                    </div>
                </div>
                <div className="under-hero-left">
                    <img
                        src={data?.value?.items?.find(i=>i.key_en=='App download Image').value}
                        className="under-hero-left-img1"
                        loading="lazy"
                        alt={t('app_preview')}
                    />
                    <img
                        src="/public/img/godot-icon.png"
                        alt={t('app_logo')}
                        className="under-hero-left-img2"
                        loading="lazy"
                    />
                </div>
            </div>
        </section>
    );
}

function Qaydha({data}) {
    const { t } = useTranslation(['landing']);

    const location = useLocation();
    const [lang, setLang] = useState('ar');

    useEffect(() => {
        const lan = (new URLSearchParams(location.search)).get('lang');
        if(lan) setLang(lan);
    }, [location.search]);

    return (
        <section className="date-calculation" aria-labelledby="date-calculation-title">
            <div className="date-calculation-container">
                <div className="date-calculation-part1 slide-right">
                    <div>
                        <h2 id="date-calculation-title">{t('with_qaydha')}</h2>
                        <h3>{lang=='ar'?(data?.value?.items?.find(i=>i.key_en=='title')?.value):(data?.value?.items?.find(i=>i.key_en=='title')?.value_en)}</h3>
                        <p>{lang=='ar'?(data?.value?.items?.find(i=>i.key_en=='description')?.value):(data?.value?.items?.find(i=>i.key_en=='description')?.value_en)}</p>
                        <a
                            href={data?.value?.items?.find(i=>i.key_en=='registration url').value+(lang?`?lang=${lang}`:'')}
                            rel="noopener noreferrer"
                            aria-label={t('register_now_aria')}
                            className="date-calculation-link"
                        >
                            {t('register_now')}
                        </a>
                    </div>
                </div>
                <div className="date-calculation-part2 slide-left">
                    <img
                        src={data?.value?.items?.find(i=>i.key_en=='Qaydha Image').value}
                        alt={t('salary_calendar_alt')}
                        loading="lazy"
                    />
                </div>
            </div>
        </section>
    );
}

function RegisterContainer({data}) {
    const { t } = useTranslation(['landing']);

    const location = useLocation();
    const [lang, setLang] = useState('ar');

    useEffect(() => {
        const lan = (new URLSearchParams(location.search)).get('lang');
        if(lan) setLang(lan);
    }, [location.search]);

    return (
        <section id="register" className="register-container" aria-label={t('registration_options')}>
            <div className="register-container-wrapper">
                {data?.value?.cards?.map((item, index) => (
                    <div className="register-container-gray1 first-Fadein" key={index}>
                        <div className="register-container-img">
                            <img
                                src={item?.items?.find(i=>i.key_en=='icon').value}
                                loading="lazy"
                                alt={t('registration_icon_alt')}
                            />
                        </div>
                        <div className="register-container-title">
                            <div className="register-container-title-p">
                                <h2 className="register-container-title-1">
                                    {
                                        lang == 'ar'?
                                        (item?.items?.find(i=>i.key_en=='title')?.value):
                                        (item?.items?.find(i=>i.key_en=='title')?.value_en)
                                    }
                                </h2>
                                <p className="register-container-title-2">
                                    {
                                        lang == 'ar'?
                                        (item?.items?.find(i=>i.key_en=='description')?.value):
                                        (item?.items?.find(i=>i.key_en=='description')?.value_en)
                                    }
                                </p>
                            </div>
                            <div className="register-container-title-link">
                                <a
                                    href={item?.items?.find(i=>i.key_en=='registration url').value+(lang?`?lang=${lang}`:'')}
                                    rel="noopener noreferrer"
                                    aria-label={t('register_as_restaurant_aria')}
                                    className="register-link"
                                >
                                    <i
                                        className="fas fa-chevron-right"
                                        style={{
                                            fontSize: "0.8rem",
                                            color: "#2D3633",
                                            marginLeft: "20px",
                                            backgroundColor: "#fa9d2b",
                                            padding: "0.18rem",
                                            borderRadius: "4px",
                                        }}
                                    ></i>
                                    {t('register_now')}
                                </a>
                            </div>
                        </div>
                    </div>
                ))}
            </div>
        </section>
    );
}

export default LandingPage;
