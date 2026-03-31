import {React , useState , useEffect} from 'react';
import { useTranslation } from 'react-i18next';
import { useLocation } from 'react-router-dom';

const Footer = ({data})=> {
    const { t } = useTranslation(['common']);
    const [lang , setLang] = useState()
    const location = useLocation()


    useEffect(()=>{
        const lang = (new URLSearchParams(location.search)).get('lang')
        if(lang) setLang(lang)
    },[location.search])

    console.log(location)

    return (
        <footer className="footer slideUp" aria-label="تذييل صفحة شلة">
            <div className="footer-container">
                <div className="footer-logo-section">
                    <div className="footer-logo" onClick={()=>window.open("/","_self")}>
                        <div className="footer-logo-img">
                            <img src="/public/img/Shellalogo.png" alt="شعار شركة شلة" loading="lazy" />
                        </div>
                        <div className="footer-logo-title">
                            <p style={{ textAlign:'center' }} dangerouslySetInnerHTML={{ __html: t("header description",{ns:'common'})}}>

                            </p>
                        </div>
                    </div>
                    <div className="footer-list-menu">
                        <h3>{t("company",{ns:'common'})}</h3>
                        <ul className="footer-list-item">
                            <li><a href={`/about-us`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("about shella",{ns:'common'})}</a></li>
                            <li><a href={`/jobs`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("jobs",{ns:'common'})}</a></li>
                            <li><a href={`/faq`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("questions and answers",{ns:'common'})}</a></li>
                            <li><a href={`/islamic-sharia`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("islamic sharia",{ns:'common'})}</a></li>
                        </ul>
                    </div>
                    <div className="footer-list-menu">
                        <h3>{t("legal",{ns:'common'})}</h3>
                        <ul className="footer-list-item">
                            {
                                location.pathname == '/join-as-kaidha-service' || location.pathname == '/qaidha-terms' ? (
                                    <li><a href={`/qaidha-terms`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("qaydha terms",{ns:'common'})}</a></li>
                                ):(
                                    <>
                                        <li><a href={`/terms-and-conditions`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("terms and conditions",{ns:'common'})}</a></li>
                                        <li><a href={`/privacy-policy`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("privacy policy",{ns:'common'})}</a></li>
                                        <li><a href={`/refund-policy`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("refund policy",{ns:'common'})}</a></li>
                                        <li><a href={`/cancelation-policy`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("cancelation policy",{ns:'common'})}</a></li>
                                        <li><a href={`/shipping-policy`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("shipping policy",{ns:'common'})}</a></li>
                                    </>
                                )
                            }


                        </ul>
                    </div>
                    <div className="footer-list-menu">
                        <h3>{t("application",{ns:'common'})}</h3>
                        <ul className="footer-list-item">
                            <li><a href={`/join-as-kaidha-service`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("join qaidha service",{ns:'common'})}</a></li>
                            <li><a href={`/join-as-driver`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("join as delivery man",{ns:'common'})}</a></li>
                            <li><a href={`/join-as-partner`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("join as partner",{ns:'common'})}</a></li>
                            <li><a href={`/join-as-worker`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("join as worker",{ns:'common'})}</a></li>
                            <li><a href={`/join-as-investor`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("join as investor",{ns:'common'})}</a></li>
                        </ul>
                    </div>
                    <div className="footer-list-menu">
                        <h3>{t("customer service",{ns:'common'})}</h3>
                        <ul className="footer-list-item">
                            <li><a href={`/customer-declarations`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("customer declarations",{ns:'common'})}</a></li>
                            <li><a href={`/contact-us`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("contact us",{ns:'common'})}</a></li>
                            <li><a href={`/repoer-violations`+(lang?`?lang=${lang}`:'')} rel="noopener noreferrer">{t("report violations",{ns:'common'})}</a></li>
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
                        <a href={data?.value?.items?.find(i=>i.key_en=='(X) url').value} target="_blank" rel="noopener noreferrer" aria-label="حساب شلة على تويتر">
                            <img src="/public/img/twitter.png" alt="تويتر" loading="lazy" />
                        </a>
                        <a href={data?.value?.items?.find(i=>i.key_en=='Instegram url').value} target="_blank" rel="noopener noreferrer" aria-label="حساب شلة على إنستغرام">
                            <img src="/public/img/instagram.png" alt="إنستغرام" loading="lazy" />
                        </a>
                        <a href={data?.value?.items?.find(i=>i.key_en=='linked-in url').value} target="_blank" rel="noopener noreferrer" aria-label="حساب شلة على لينكدإن">
                            <img src="/public/img/linkedin.png" alt="لينكدإن" loading="lazy" />
                        </a>
                        <a href={data?.value?.items?.find(i=>i.key_en=='Facebook url').value} target="_blank" rel="noopener noreferrer" aria-label="حساب شلة على فيسبوك">
                            <img src="/public/img/facebook.png" alt="فيسبوك" loading="lazy" />
                        </a>
                    </div>
                </div>
            </div>
        </footer>
    );
}

export default Footer;
