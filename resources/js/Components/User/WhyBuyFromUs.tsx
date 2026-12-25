import React from "react";

const reasons = [
    {
        id: 1,
        title: "Weight and purity listed",
        text: "Every bar shows its weight in grams and its fineness, so you know exactly what you are paying for.",
    },
    {
        id: 2,
        title: "Prices in naira",
        text: "No conversions to work out. The price you see is the price you pay at checkout.",
    },
    {
        id: 3,
        title: "Secure payment",
        text: "Pay with Paystack by card, bank transfer or USSD. We never see your card details.",
    },
    {
        id: 4,
        title: "Delivered to your door",
        text: "Add your delivery address at checkout and follow every order from your account.",
    },
];

const WhyBuyFromUs: React.FC = () => {
    return (
        <div className="p-4 rounded-lg mb-6">
            <h2 className="text-2xl font-bold mb-4">WHY BUY FROM US</h2>
            <div className="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
                {reasons.map((reason) => (
                    <div
                        key={reason.id}
                        className="rounded-lg p-6 bg-gradient-to-br from-yellow-700 via-yellow-900 to-black text-white shadow"
                    >
                        <h3 className="text-xl font-bold mb-2">{reason.title}</h3>
                        <p className="text-yellow-50">{reason.text}</p>
                    </div>
                ))}
            </div>
        </div>
    );
};

export default WhyBuyFromUs;
