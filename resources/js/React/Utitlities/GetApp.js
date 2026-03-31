import { React } from "react";
import { useTranslation } from 'react-i18next';

const GetApp = ({data}) => {
    const { t } = useTranslation(['common']);

    return (
        <section className="getapp-section" aria-labelledby="getapp-title">
            <div className="getapp-section-container">
                <div className="getapp-section-title">
                    <h3 id="getapp-title">{t('download_app')}</h3>
                    <p>
                        {t('getapp_description')}
                    </p>
                </div>
                <div className="getapp-section-links">
                    <a
                        href={data?.value?.items?.find(i=>i.key_en=='title').value}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={t('download_shl_app_ios')}
                    >
                        <img src="/public/img/Badge1.webp" style={{ objectFit:'contain' }} alt={t('download_from_appstore')} loading="lazy" />
                    </a>
                    <a
                        href={data?.value?.items?.find(i=>i.key_en=='Google play url').value}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={t('download_shl_app_android')}
                    >
                        <img src="/public/img/Badge2.webp" style={{ objectFit:'contain' }} alt={t('download_from_playstore')} loading="lazy" />
                    </a>
                    <a
                        href={data?.value?.items?.find(i=>i.key_en=='App Gallery url').value}
                        target="_blank"
                        rel="noopener noreferrer"
                        aria-label={t('download_shl_app_huawei')}
                    >
                        <img src="/public/img/Badge3.webp" style={{ objectFit:'contain' }} alt={t('download_from_appgallery')} loading="lazy" />
                    </a>
                </div>
            </div>
        </section>
    );
}
export default GetApp;
