import Slider from 'react-slick';
import 'slick-carousel/slick/slick.css';
import 'slick-carousel/slick/slick-theme.css';
import { useEffect, useRef, useState } from 'react';
import { useLocation } from 'react-router-dom';

const MySlider = ({items}) => {
    const [index, setIndex] = useState(0);
    const [count, setCount] = useState(items.length);
    const [lang , setLang] = useState('ar')
    const location = useLocation()
    const [loaded , setLoaded] = useState(false)

    const currentVideo = useRef(null)
    //const [current,setCurrent] = useState(null)

    useEffect(()=>{
        const lang = (new URLSearchParams(location.search)).get('lang')
        if(lang) setLang(lang)
    },[location.search])


    const move = ()=>setIndex(prevIndex => prevIndex === count-1 ? 0 : prevIndex + 1)

    useEffect(() => {
        if(loaded){
            if(items != null ){
                if(items.length){
                    if(items?.[index].type?.startsWith('image') || items?.[index].type == 'img' || items?.[index].type == 'image'){
                        const timer = setTimeout(() => {
                            move();
                        }, 5000);

                        return () => clearTimeout(timer);
                    }else{
                        Array.from(document.getElementsByClassName('paused-video')).forEach(p => {p.pause?.(); });
                        console.log('seeking')
                        //currentVideo?.current?.play()
                    }
                }
            }

        }else setLoaded(true)
    }, [index, count,loaded]);

    //useEffect(()=>console.log(currentVideoRef.current.duration),[currentVideoRef.current])

    return (
        (items && (items?.length))?(
        <div className='position-relative w-100 overflow-hidden'>
            {/* Left Arrow */}
            <button
                style={{
                    position: 'absolute',
                    top: '50%',
                    left: 10,
                    transform: 'translateY(-50%)',
                    background: 'rgba(0,0,0,0.15)',
                    border: 'none',
                    borderRadius: '50%',
                    width: 40,
                    height: 80,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    zIndex: 2,
                    cursor: 'pointer'
                }}
                onClick={() => setIndex(index === 0 ? count - 1 : index - 1)}
                aria-label="Previous"
            >
                <span className="material-symbols-outlined" style={{fontSize: 40, color: '#fff', userSelect: 'none'}}>chevron_left</span>
            </button>
            {/* Right Arrow */}
            <button
                style={{
                    position: 'absolute',
                    top: '50%',
                    right: 10,
                    transform: 'translateY(-50%)',
                    background: 'rgba(0,0,0,0.15)',
                    border: 'none',
                    borderRadius: '50%',
                    width: 40,
                    height: 80,
                    display: 'flex',
                    alignItems: 'center',
                    justifyContent: 'center',
                    zIndex: 2,
                    cursor: 'pointer'
                }}
                onClick={() => setIndex(index === count - 1 ? 0 : index + 1)}
                aria-label="Next"
            >
                <span className="material-symbols-outlined" style={{fontSize: 40, color: '#fff', userSelect: 'none'}}>chevron_right</span>
            </button>
            <div className='d-flex' style={{
                width: `${count * 100}%`,
                transition: 'transform 0.3s ease-in-out',
                transform: `translateX(${(index )* ( 1 /count) * 100 * (lang == 'ar' ? 1 : -1)}%)`,
                height: '100%'
            }}>
                {
                    items?.map((item,ind)=>
                        <div key={ind} className='w-100'>
                            {
                                item.type.startsWith('image') || item.type == 'img' || item.type =='image'?
                                <img src={item.name} height={'100%'} width={'100%'} style={{ maxHeight:'90vh' , objectPosition:'center' }}/>
                                :(
                                    index == (ind) ?
                                    <video ref={currentVideo} onEnded={(e)=>{e.target.currentTime=0;move()}} src={item.name} controls height={'100%'}   style={{ maxHeight:'90vh' , objectPosition:'center' , borderRadius:'10px' }}/>
                                    :<video className='paused-video' src={item.name} onEnded={(e)=>{e.target.currentTime=0;move()}}  controls height={'100%'}  style={{ maxHeight:'90vh' , objectPosition:'center' , borderRadius:'10px' }}/>
                                )
                            }

                        </div>
                    )
                }
            </div>
            {
            <div className='position-absolute top-0 w-100 d-flex flex-column justify-content-end' style={{background:'linear-gradient(180deg, rgba(0,0,0,1) 0% , rgba(0,0,0,0) 100%)'}}>
                <div className='d-flex justify-content-center'>
                    <div className='p-2 d-flex'>
                        {
                            items?.map((item,i)=>
                                <div key={i} className='px-1' style={{ cursor:'pointer' }} onClick={()=>setIndex(i)}>
                                    {
                                        item.type.startsWith('image') || item.type == 'img' || item.type =='image'?
                                        <img
                                            src={item.name}
                                            style={{
                                                border: i==index ? '2px solid green' : 'none',
                                                height: '60px',
                                                width: '90px',
                                                maxHeight: '90px',
                                                maxWidth: '120px',
                                                objectFit: 'cover',
                                                objectPosition: 'center',
                                                 borderRadius: '6px',
                                                // Responsive: scale down on small screens
                                                ...(window.innerWidth <= 600 ? {
                                                    height: '36px',
                                                    width: '54px',
                                                    maxHeight: '54px',
                                                    maxWidth: '70px',
                                                } : {})
                                            }}
                                        />
                                        :
                                        <video
                                            onPlay={(e) => e.currentTarget.pause()}
                                            src={item.name}
                                            autoPlay={false}
                                            style={{
                                                border: i==index ? '2px solid green' : 'none',
                                                height: '60px',
                                                width: '90px',
                                                maxHeight: '90px',
                                                maxWidth: '120px',
                                                objectFit: 'cover',
                                                objectPosition: 'center',
                                                borderRadius: '6px',
                                                ...(window.innerWidth <= 600 ? {
                                                    height: '36px',
                                                    width: '54px',
                                                    maxHeight: '54px',
                                                    maxWidth: '70px',
                                                } : {})
                                            }}
                                        />
                                    }

                                </div>
                            )
                        }
                    </div>
                </div>
            </div>
            }

        </div>):(<div className='position-relative w-100 overflow-hidden'>
            <div className='d-flex' style={{
                width: `${100}%`,
                height: '100%'
            }}>

                (<div className='w-100'><img src={"http://localhost:8000/public/img/empty.png"} height={'100%'} width={'100%'}/></div>)

            </div>
        </div>)
    );
};

export default MySlider
