import React from "react";
import Slider from "react-slick";
import "slick-carousel/slick/slick.css";
import "slick-carousel/slick/slick-theme.css";

const slides = [
    {
        id: 1,
        title: "Welcome to Minted Gold",
        description: "Buy gold bars online and have them delivered to your door in Nigeria.",
        link: "#products",
        buttonText: "Shop Gold Bars",
    },
    {
        id: 2,
        title: "Weight and purity on every bar",
        description: "See the exact weight and fineness before you buy, with prices in naira.",
        link: "#products",
        buttonText: "Browse Bars",
    },
    {
        id: 3,
        title: "Pay securely with Paystack",
        description: "Card, bank transfer or USSD, and follow your order from your account.",
        link: "#products",
        buttonText: "Start Shopping",
    },
];

const HeroSection: React.FC = () => {
    const settings = {
        dots: true,
        infinite: true,
        speed: 500,
        slidesToShow: 1,
        slidesToScroll: 1,
        autoplay: true,
        autoplaySpeed: 5000,
    };

    return (
        <section className="relative h-screen w-full overflow-hidden">
            <Slider {...settings}>
                {slides.map((slide) => (
                    <div key={slide.id}>
                        <div
                            className="relative h-screen flex items-center justify-center text-center text-white"
                            style={{
                                backgroundImage:
                                    "radial-gradient(circle at 30% 30%, #b8860b 0%, #3b2a05 45%, #0b0b0b 100%)",
                            }}
                        >
                            <div className="absolute inset-0 bg-black bg-opacity-30"></div>
                            <div className="relative z-10 p-6 md:p-12 flex flex-col items-center">
                                <img
                                    src="/image/mgj.png"
                                    alt="Minted Gold"
                                    className="w-32 h-32 md:w-40 md:h-40 mb-4 rounded-full object-cover"
                                />
                                <h1 className="text-4xl md:text-6xl font-bold mb-4">
                                    {slide.title}
                                </h1>
                                <p className="text-xl md:text-2xl mb-6">
                                    {slide.description}
                                </p>
                                <a
                                    href={slide.link}
                                    className="bg-yellow-600 hover:bg-yellow-500 text-white py-3 px-6 rounded-full text-lg"
                                >
                                    {slide.buttonText}
                                </a>
                            </div>
                        </div>
                    </div>
                ))}
            </Slider>
        </section>
    );
};

export default HeroSection;
