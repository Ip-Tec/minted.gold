import React, { useEffect, useState } from "react";
import ProductGallery from "@/Components/User/ProductGallery";
import ProductDetails from "@/Components/User/ProductDetails";
import RelatedProducts from "@/Components/User/RelatedProducts";
import Header from "@/Components/User/Header";
import { ToastProvider } from "@/Context/ToastContext";
import { CartProvider } from "@/Context/CartContext";
import ProductReviews, { ProductReview } from "@/Components/User/ProductReviews";

interface ProductImage {
    id: number;
    src: string;
}

interface Product {
    id: number;
    slug: string;
    name: string;
    price: number;
    slang_price: number;
    description: string;
    features: string[];
    images: string;
    rating: number;
    main_image: string;
    weight_grams?: number | null;
    purity?: string | null;
    refiner?: string | null;
}

interface ViewPageProps {
    product: Product;
    relatedProducts: Product[];
    wishlist: number[];
    CartItems: any[]; // Adjust type as per your cart item structure
    reviews?: ProductReview[];
}

const ViewPage: React.FC<ViewPageProps> = ({
    product,
    relatedProducts,
    wishlist,
    CartItems,
    reviews = [],
}) => {
    // images comes from the server as a JSON string of URLs.
    let imageArray: string[] = [];
    try {
        const parsed = Array.isArray(product.images)
            ? product.images
            : JSON.parse(product.images || "[]");
        imageArray = Array.isArray(parsed) ? parsed : [];
    } catch {
        imageArray = [];
    }
    const transformedImages: ProductImage[] = imageArray.map(
        (url: string, index: number) => ({
            id: index,
            src: url,
        })
    );

    return (
        <>
            <ToastProvider>
                <CartProvider>
                    <Header initialCartItems={CartItems || []} />
                    <div className="container mx-auto p-4 mt-12">
                        <ProductGallery
                            images={transformedImages}
                            mainImage={product.main_image}
                        />
                        <div className="mt-6">
                            <ProductDetails
                                slug={product.slug}
                                name={product.name}
                                price={product.price}
                                slang_price={product.slang_price}
                                description={product.description}
                                features={product.features}
                                rating={product.rating}
                                weight_grams={product.weight_grams}
                                purity={product.purity}
                                refiner={product.refiner}
                            />
                        </div>
                        <ProductReviews productId={product.id} reviews={reviews} />
                        <div className="mt-6">
                            <RelatedProducts
                                products={relatedProducts}
                                wishlist={wishlist}
                            />
                        </div>
                    </div>
                </CartProvider>
            </ToastProvider>
        </>
    );
};

export default ViewPage;
