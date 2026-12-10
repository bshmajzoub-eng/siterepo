const jsonData = {
    "@context": "https://schema.org",
    "@type": "LocalBusiness",
    "name": "<?php echo htmlspecialchars($client_name); ?>",
    "address": {
        "@type": "PostalAddress",
        "addressLocality": "<?php echo htmlspecialchars($target_cities); ?>"
    },
    "telephone": "<?php echo htmlspecialchars($phone_number); ?>",
    "url": "http://<?php echo $_SERVER['HTTP_HOST']; ?>",
    "sameAs": ["https://wa.me/<?php echo htmlspecialchars($phone_number2); ?>"]
};

const script = document.createElement('script');
script.type = 'application/ld+json';
script.innerHTML = JSON.stringify(jsonData);
document.head.appendChild(script);