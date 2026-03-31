import i18n from 'i18next';
import { initReactI18next } from 'react-i18next';

import enCommon from './locales/en/common.json';
import arCommon from './locales/ar/common.json';
import enJoinAsDriver from './locales/en/join-as-driver.json'
import arJoinAsDriver from './locales/ar/join-as-driver.json'
import enJoinAsInvestor from './locales/en/join-as-investor.json';
import arJoinAsInvestor from './locales/ar/join-as-investor.json';
import enJoinAsPartner from './locales/en/join-as-partner.json';
import arJoinAsPartner from './locales/ar/join-as-partner.json';
import enJoinAsWorker from './locales/en/join-as-worker.json';
import arJoinAsWorker from './locales/ar/join-as-worker.json';
import enKaidhaService from './locales/en/kaidha-service.json';
import arKaidhaService from './locales/ar/kaidha-service.json';
import enLanding from './locales/en/landing.json';
import arLanding from './locales/ar/landing.json';
import enPrivacyPolicy from './locales/en/privacy-policy.json';
import arPrivacyPolicy from './locales/ar/privacy-policy.json';

import enRefundPolicy from './locales/en/refund-policy.json';
import arRefundPolicy from './locales/ar/refund-policy.json';

import enShippingPolicy from './locales/en/shipping-policy.json';
import arShippingPolicy from './locales/ar/shipping-policy.json';

import enCancelationPolicy from './locales/en/cancelation-policy.json';
import arCancelationPolicy from './locales/ar/cancelation-policy .json';

import enAboutUsPolicy from './locales/en/about-us.json';
import arAboutUsPolicy from './locales/ar/about-us.json';

import enTermsAndConditions from './locales/en/terms-and-conditions.json';
import arTermsAndConditions from './locales/ar/terms-and-conditions.json';
import enQaidhaTerms from './locales/en/qaidha-terms.json';
import arQaidhaTerms from './locales/ar/qaidha-terms.json';

import enIslamicSharia from './locales/en/islamic-sharia.json';
import arIslamicSharia from './locales/ar/islamic-sharia.json';
import IslamicSharia from '../LandingPage/islamicSharia';

function getQueryParam(param) {
  const urlParams = new URLSearchParams(window.location.search);
  return urlParams.get(param);
}

i18n
  .use(initReactI18next)
  .init({
    resources: {
      en: {
        common: enCommon,
        joinAsDriver:enJoinAsDriver,
        joinAsInvestor : enJoinAsInvestor,
        joinAsPartner:enJoinAsPartner,
        joinAsWorker:enJoinAsWorker,
        kaidhaService:enKaidhaService,
        landing:enLanding,
        privacyPolicy:enPrivacyPolicy,
        qaidhaTerms:enQaidhaTerms,
        termsAndConditions:enTermsAndConditions,
        refundPolicy:enRefundPolicy,
        cancelationPolicy:enCancelationPolicy,
        shippingPolicy:enShippingPolicy,
        aboutUs:enAboutUsPolicy,
        islamicSharia:enIslamicSharia
      },
      ar: {
        common: arCommon,
        joinAsDriver:arJoinAsDriver,
        joinAsInvestor : arJoinAsInvestor,
        joinAsPartner:arJoinAsPartner,
        joinAsWorker:arJoinAsWorker,
        kaidhaService:arKaidhaService,
        landing:arLanding,
        privacyPolicy:arPrivacyPolicy,
        qaidhaTerms:arQaidhaTerms,
        termsAndConditions:arTermsAndConditions,
        refundPolicy:arRefundPolicy,
        cancelationPolicy:arCancelationPolicy,
        shippingPolicy:arShippingPolicy,
        aboutUs:arAboutUsPolicy,
        islamicSharia:arIslamicSharia
      }
    },
    lng: getQueryParam('lang')??'ar', // اللغة الافتراضية
    fallbackLng: getQueryParam('lang')??'ar',
    interpolation: {
      escapeValue: false
    },
    ns: ['islamicSharia','refundPolicy','cancelationPolicy','shippingPolicy','aboutUs','common' ,'joinAsDriver' , 'joinAsInvestor','joinAsPartner','joinAsWorker','kaidhaService','landing','privacyPolicy','qaidhaTerms','termsAndConditions'], // أسماء النطاقات
    defaultNS: 'common'
  });

export default i18n;
