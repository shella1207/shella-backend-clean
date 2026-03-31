import {React , useState , useEffect} from 'react';
import { useNavigate, useLocation } from 'react-router-dom';
import LanguageSwitcher from '../CustomComponents/LanguageSwitcher';

const Header = ()=> {
    const [showHeader, setShowHeader] = useState(true);

    const handleScroll = () => {
        if (window.scrollY > 50) {
            setShowHeader(false);
        } else {
            setShowHeader(true);
        }
    };

    useEffect(() => {
        window.addEventListener('scroll', handleScroll);
        return () => {
            window.removeEventListener('scroll', handleScroll);
        };
    }, []);

    return (
        <header className={`header ${showHeader ? 'visible' : 'hidden'}`}>
            <div className="logo"  onClick={()=>window.open("/","_self")}>
                <img src="/public/img/Shellalogo.png" alt="Shella company logo" />
            </div>
            <LanguageSwitcher/>
        </header>
    );
}

export default Header;
