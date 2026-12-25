// src/Components/ProductDetails.tsx

import React from "react";
import ProductRating from "./ProductRating";
import AddToCartButton from "./AddToCartButton";

interface ProductDetailsProps {
    slug: string;
    name: string;
    price: number;
    slang_price: number;
    description: string;
    features?: string[];
    rating: number;
    weight_grams?: number | null;
    purity?: string | null;
    refiner?: string | null;
}

const currencyFormat = (total: number) => {
    return new Intl.NumberFormat("en-NG", {
        style: "currency",
        currency: "NGN",
    }).format(total);
};
const ProductDetails: React.FC<ProductDetailsProps> = ({
    slug,
    name,
    price,
    slang_price,
    description,
    features,
    rating,
    weight_grams,
    purity,
    refiner,
}) => {
    return (
        <div>
            <h1 className="text-2xl font-bold">{name}</h1>
            <p className="text-gray-700">{description}</p>
            <div className="text-lg font-semibold">
                <div className="flex items-center mb-2 gap-4">
                    <span className="text-lg text-gray-700">
                        {currencyFormat(price)}
                    </span>
                    <span className="text-gray-500 line-through ml-2">
                        {currencyFormat(slang_price)}
                    </span>
                </div>
            </div>
            {(weight_grams || purity || refiner) && (
                <dl className="grid grid-cols-2 md:grid-cols-3 gap-2 my-3 text-sm">
                    {weight_grams ? (
                        <div className="p-2 rounded bg-yellow-50 dark:bg-gray-800">
                            <dt className="text-gray-500">Weight</dt>
                            <dd className="font-semibold">{Number(weight_grams)} g</dd>
                        </div>
                    ) : null}
                    {purity ? (
                        <div className="p-2 rounded bg-yellow-50 dark:bg-gray-800">
                            <dt className="text-gray-500">Purity</dt>
                            <dd className="font-semibold">{purity}</dd>
                        </div>
                    ) : null}
                    {refiner ? (
                        <div className="p-2 rounded bg-yellow-50 dark:bg-gray-800">
                            <dt className="text-gray-500">Refiner</dt>
                            <dd className="font-semibold">{refiner}</dd>
                        </div>
                    ) : null}
                </dl>
            )}
            <p className="text-yellow-500">
                <ProductRating rating={rating} />
            </p>
            {features && features.length > 0 && (
                <ul className="list-disc list-inside">
                    {features.map((feature, index) => (
                        <li key={index}>{feature}</li>
                    ))}
                </ul>
            )}
            <AddToCartButton
                productSlug={slug}
                quantity={1}
                prop="bg-orange-500 text-white hover:bg-orange-700 px-4 py-2 mt-4 rounded-md w-full cursor-pointer md:w-[30%] text-center"
            />
        </div>
    );
};

export default ProductDetails;
