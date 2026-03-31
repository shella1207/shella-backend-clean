
import React from 'react';
import ReactDOM from 'react-dom/client';
import JoinAsPartner from './React/LandingPage/joinAsPartner.js';
import JoinAsAdriver from './React/LandingPage/joinAsDriver.js';
import JoinAsInvestor from './React/LandingPage/joinAsInvestor.js';
import JoinAsWorker from './React/LandingPage/joinAsWorker.js';
import JoinAsKaidhaService from './React/LandingPage/joinAsKaidhaService.js';
import LandingPage from './React/LandingPage/app.js';
import PrivacyPolicy from './React/LandingPage/privacyPolicy.js';
import TermsAndConditions from './React/LandingPage/termsAndConditions.js';
import QaidhaTerms from './React/LandingPage/qaidhaTerms.js';
import { BrowserRouter, Router } from 'react-router-dom';
import './React/i18n/i18n.js';
import RefundPolicy from './React/LandingPage/refundPolicy.js';
import CancelationPolicy from './React/LandingPage/cancelationPolicy.js';
import ShippingPolicy from './React/LandingPage/shippingPolicy.js';
import AboutUs from './React/LandingPage/aboutUs.js';
import EmptyPage from './React/LandingPage/emptyPage.js';
import IslamicSharia from './React/LandingPage/islamicSharia.js';
import Echo from 'laravel-echo';


require('./bootstrap');
initialize();

function initialize() {
    const rootElement = document.getElementById('root');
    if(rootElement) {
        const type = rootElement.getAttribute('data-type');
        const dataPageAttr = rootElement.getAttribute('data-page');
        let data = null;
        
        try {
            if (dataPageAttr && dataPageAttr !== 'null' && dataPageAttr !== '') {
                data = JSON.parse(dataPageAttr);
            }
        } catch (e) {
            console.error('Failed to parse data-page attribute:', e);
            data = null;
        }

        if(type) {
            const comp = GetComponent(type, data);
            if(comp) {
                const root = ReactDOM.createRoot(rootElement);
                root.render(
                    <BrowserRouter>
                        {comp}
                    </BrowserRouter>
                );
            }
        }
    }
}

function GetComponent(type, data) {
    switch(type) {
        case 'landing':
            return <LandingPage pageData={data} />;
        case 'join-as-partner':
            return <JoinAsPartner pageData={data} />;
        case 'join-as-driver':
            return <JoinAsAdriver pageData={data} />;
        case 'join-as-investor':
            return <JoinAsInvestor data={data} />;
        case 'join-as-worker':
            return <JoinAsWorker data={data} />;
        case 'join-as-kaidha':
            return <JoinAsKaidhaService data={data} />;
        case 'privacy-policy':
            return <PrivacyPolicy pageData={data} />
        case 'refund-policy':
            return <RefundPolicy pageData={data} />
        case 'cancelation-policy':
            return <CancelationPolicy pageData={data} />
        case 'shipping-policy':
            return <ShippingPolicy pageData={data} />
        case 'about-us':
            return <AboutUs pageData={data} />
        case 'terms-and-conditions':
            return <TermsAndConditions pageData={data} />
        case 'qaidha-terms':
            return <QaidhaTerms pageData={data} />
        case 'islamic-sharia':
            return <IslamicSharia pageData={data} />
        case 'empty':
            return <EmptyPage pageData={data}/>
        default:
            window.open('/', '_self');
            return null;
    }
}


// resources/js/app.js

