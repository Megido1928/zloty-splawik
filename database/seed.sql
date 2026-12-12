-- Dane startowe dla sklepu wędkarskiego „Złoty Spławik”
SET NAMES utf8mb4;

-- Konta demo:
-- Sprzedawca: sprzedawca@zlotysplawik.pl / Sprzedawca123!
-- Klient:     klient@zlotysplawik.pl     / Klient123!
INSERT INTO users (id, email, password_hash, role, full_name, phone, address, city, postal_code) VALUES
(1, 'sprzedawca@zlotysplawik.pl', '$argon2id$v=19$m=65536,t=4,p=1$OC51S0ouMDZidlVGQ3NneA$3m30E8eDnSDYhjB2hyAcEkFyOFR+DB1Zc1G5Fyc4+lw', 'seller', 'Marek Kowalski', '+48 601 234 567', 'ul. Jeziorna 14', 'Giżycko', '11-500'),
(2, 'klient@zlotysplawik.pl', '$argon2id$v=19$m=65536,t=4,p=1$SG9PczFDdlpybVk4QVU0UQ$aEBmFMJfHOkBAzLRXbI1b6H5t71HW9jRMVOcMG5AGHw', 'customer', 'Jan Nowak', '+48 502 987 654', 'ul. Wędkarska 8/3', 'Olsztyn', '10-120');

-- 5 kategorii zgodnych z wymaganiami
INSERT INTO categories (id, name, slug, description, sort_order) VALUES
(1, 'Wędki', 'wedki', 'Wędziska spinningowe, karpiowe, feederowe i spławikowe dla początkujących i zaawansowanych.', 1),
(2, 'Przynęty', 'przynety', 'Woblery, gumy, błystki i przynęty powierzchniowe na szczupaka, sandacza i okonia.', 2),
(3, 'Akcesoria', 'akcesoria', 'Kołowrotki, plecionki, podbieraki, pudełka i drobny sprzęt nad wodę.', 3),
(4, 'Zanęty', 'zanety', 'Mieszanki zanętowe, pellety, kulki proteinowe i atraktory zapachowe.', 4),
(5, 'Odzież', 'odziez', 'Wodery, kurtki membranowe, czapki polaryzacyjne i rękawice wędkarskie.', 5);

-- 15 produktów wędkarskich (po 3 na kategorię)
INSERT INTO products (id, category_id, name, slug, description, specs, price, stock, image_path, weather_tag, is_active) VALUES
-- Wędki (1)
(1, 1, 'Wędka Spinningowa Mazury Carbon 2.40m', 'wedka-spinningowa-mazury-carbon-240',
 'Lekki i szybki blank z wysokomodułowego włókna węglowego 30T. Idealna do połowu szczupaków i sandaczy z brzegu oraz łodzi.',
 'Długość: 240 cm | Ciężar wyrzutu: 10-35 g | Waga: 142 g | Sekcje: 2 | Akcja: Fast',
 349.00, 14, '/assets/img/cat-wedki.svg', 'any', 1),
(2, 1, 'Wędka Karpiowa Pro Carp 3.60m 3.0lb', 'wedka-karpiowa-pro-carp-360',
 'Mocne wędzisko karpiowe o parabolicznej pracy, zapewniające pewne dalekie rzuty nawet przy silnym bocznym wietrze.',
 'Długość: 360 cm | Krzywa ugięcia: 3.0 lb | Przelotka startowa: 50 mm | Sekcje: 2',
 489.00, 8, '/assets/img/cat-wedki.svg', 'wind', 1),
(3, 1, 'Wędka Feeder Method River 3.30m', 'wedka-feeder-method-river-330',
 'Wszechstronny feeder z trzema wymiennymi szczytówkami (1oz, 2oz, 3oz). Świetnie sygnalizuje najdelikatniejsze brania leszczy i linów.',
 'Długość: 330 cm | Ciężar wyrzutu: do 90 g | Szczytówki: 3x węglowe | Rękojeść: korek + EVA',
 279.00, 11, '/assets/img/cat-wedki.svg', 'any', 1),

-- Przynęty (2)
(4, 2, 'Wobler Szczupakowy Pike Hunter 12cm', 'wobler-szczupakowy-pike-hunter-12',
 'Dwuczęściowy wobler pływający o agresywnej, lusterkującej pracy. Wyposażony w system dalekiego rzutu i ostre kotwice VMC.',
 'Długość: 12 cm | Waga: 24 g | Głębokość pracy: 1.0-2.5 m | Kolor: Okoń naturalny',
 44.90, 35, '/assets/img/cat-przynety.svg', 'sun', 1),
(5, 2, 'Zestaw Gum Sandaczowych Ripper 10cm (8 szt.)', 'zestaw-gum-sandaczowych-ripper-10',
 'Miękkie rippery o intensywnej pracy ogonka. Zestaw zawiera 8 sprawdzonych kolorów (od naturalnych po fluo na mętną wodę).',
 'Długość: 10 cm | Ilość w zestawie: 8 szt. | Polecane główki: 10-20 g | Aromat: krewetka',
 39.50, 42, '/assets/img/cat-przynety.svg', 'wind', 1),
(6, 2, 'Błystka Obrotowa Srebrny Błysk #3', 'blystka-obrotowa-srebrny-blysk-3',
 'Klasyczna obrotówka ze skrzydełkiem w kolorze srebrnym z czerwonymi kropkami. Niezawodna na okonie, klenie i pstrągi w słoneczne dni.',
 'Rozmiar: #3 | Waga: 7.5 g | Kotwica: nr 6 z chwostem | Korpus: mosiądz',
 16.90, 60, '/assets/img/cat-przynety.svg', 'sun', 1),

-- Akcesoria (3)
(7, 3, 'Kołowrotek Spinningowy Drapieżnik 3000FD', 'kolowrotek-spinningowy-drapieznik-3000fd',
 'Płynny hamulec przedni z karbonowymi podkładkami i 7 łożyskami kulkowymi. Zaprojektowany do intensywnego łowienia na plecionkę.',
 'Rozmiar: 3000 | Przełożenie: 5.2:1 | Łożyska: 6+1 | Siła hamulca: 9 kg | Waga: 248 g',
 289.00, 12, '/assets/img/cat-akcesoria.svg', 'any', 1),
(8, 3, 'Plecionka 8-Splotowa Braid Master 0.14mm 150m', 'plecionka-8-splotowa-braid-master-014',
 'Ciasno pleciona, gładka i cicha na przelotkach plecionka o zerowej rozciągliwości. Doskonale przekazuje delikatne brania.',
 'Średnica: 0.14 mm | Wytrzymałość: 11.4 kg | Długość: 150 m | Kolor: Ciemna zieleń',
 74.00, 28, '/assets/img/cat-akcesoria.svg', 'wind', 1),
(9, 3, 'Podbierak Składany Gumowany 2.20m', 'podbierak-skladany-gumowany-220',
 'Bezpieczna dla ryb, szybkoschnąca siatka gumowana, w którą nie wplątują się kotwice woblerów. Aluminiowa sztyca teleskopowa.',
 'Długość całkowita: 220 cm | Kosz: 60x55 cm | Siatka: gumowana 10 mm | Transport: 85 cm',
 119.00, 16, '/assets/img/cat-akcesoria.svg', 'any', 1),

-- Zanęty (4)
(10, 4, 'Zanęta Leszczowo-Płociowa Złote Jezioro 2kg', 'zaneta-leszczowo-plociowa-zlote-jezioro-2kg',
 'Słodka, aromatyczna zanęta o średniej frakcji z dodatkiem prażonych konopi i pieczywa fluo. Skuteczna w jeziorach i wolnych rzekach.',
 'Waga: 2 kg | Aromat: wanilia-piernik | Przeznaczenie: leszcz, płoć, krąp',
 32.00, 45, '/assets/img/cat-zanety.svg', 'any', 1),
(11, 4, 'Pellet Method Feeder Halibut 2mm 1kg', 'pellet-method-feeder-halibut-2mm-1kg',
 'Wysokobiałkowy pellet olejowy z mączką rybną i olejem z halibuta. Szybko pracuje w podajniku, tworząc intensywną chmurę zapachową.',
 'Waga: 1 kg | Średnica: 2 mm | Białko: 44% | Czas namaczania: 2 min',
 26.50, 50, '/assets/img/cat-zanety.svg', 'cold', 1),
(12, 4, 'Kulki Proteinowe Scopex-Truskawka 20mm 1kg', 'kulki-proteinowe-scopex-truskawka-20mm',
 'Tonące kulki karpiowe bogate w aminokwasy i naturalne ekstrakty. Stabilne w wodzie do 24 godzin.',
 'Waga: 1 kg | Średnica: 20 mm | Typ: tonące | Smak: Scopex & Truskawka',
 49.00, 25, '/assets/img/cat-zanety.svg', 'sun', 1),

-- Odzież (5)
(13, 5, 'Kurtka Wędkarska Membranowa StormGuard 15000', 'kurtka-wedkarska-stormguard-15000',
 'Wodoodporna i oddychająca kurtka z klejonymi szwami, regulowanym kapturem i kieszeniami na pudełka z przynętami. Niezawodna w ulewę.',
 'Wodoodporność: 15 000 mm | Oddychalność: 8 000 g/m² | Rozmiary: M-XXL | Kolor: Oliwkowy',
 389.00, 9, '/assets/img/cat-odziez.svg', 'rain', 1),
(14, 5, 'Spodniobuty Neoprenowe WarmWater 4.5mm', 'spodniobuty-neoprenowe-warmwater-45mm',
 'Ciepłe wodery z grubego neoprenu 4.5 mm ze zintegrowanymi butami z antypoślizgową podeszwą. Idealne na chłodne poranki i jesienne brodzenie.',
 'Materiał: neopren 4.5 mm | Buty: filc + guma | Kieszeń piersiowa z ocieplaczem',
 449.00, 7, '/assets/img/cat-odziez.svg', 'cold', 1),
(15, 5, 'Okulary Polaryzacyjne Amber View + Czapka', 'okulary-polaryzacyjne-amber-view',
 'Okulary redukujące odblaski na tafli wody z filtrem UV400 w zestawie z przewiewną czapką z daszkiem. Pozwalają wypatrzyć ryby w czystej wodzie.',
 'Soczewki: bursztynowe TAC | Filtr: UV400 | W zestawie: twarde etui + czapka',
 89.00, 22, '/assets/img/cat-odziez.svg', 'sun', 1);

-- Kody rabatowe
INSERT INTO coupons (id, code, discount_percent, min_order_amount, is_active, expires_at) VALUES
(1, 'RYBA10', 10, 0.00, 1, '2027-12-31 23:59:59'),
(2, 'SZCZUPAK15', 15, 200.00, 1, '2027-12-31 23:59:59');

-- Przykładowe zamówienia klienta (id = 2)
INSERT INTO orders (id, user_id, status, subtotal, discount_amount, total_amount, coupon_code, shipping_name, shipping_address, shipping_city, shipping_postal_code, shipping_phone, payment_method, notes) VALUES
(1, 2, 'dostarczone', 393.90, 39.39, 354.51, 'RYBA10', 'Jan Nowak', 'ul. Wędkarska 8/3', 'Olsztyn', '10-120', '+48 502 987 654', 'przelew', 'Proszę o solidne zabezpieczenie wędki w tubie.'),
(2, 2, 'w_realizacji', 113.50, 0.00, 113.50, NULL, 'Jan Nowak', 'ul. Wędkarska 8/3', 'Olsztyn', '10-120', '+48 502 987 654', 'za_pobraniem', NULL);

INSERT INTO order_items (order_id, product_id, product_name_snapshot, unit_price, quantity) VALUES
(1, 1, 'Wędka Spinningowa Mazury Carbon 2.40m', 349.00, 1),
(1, 4, 'Wobler Szczupakowy Pike Hunter 12cm', 44.90, 1),
(2, 8, 'Plecionka 8-Splotowa Braid Master 0.14mm 150m', 74.00, 1),
(2, 5, 'Zestaw Gum Sandaczowych Ripper 10cm (8 szt.)', 39.50, 1);

-- Przykładowe opinie
INSERT INTO reviews (product_id, user_id, rating, comment) VALUES
(1, 2, 5, 'Świetnie leży w dłoni, bardzo czuły blank. Pierwszy wyjazd na Mazury i od razu szczupak 74 cm!'),
(4, 2, 5, 'Bardzo naturalna praca w wodzie, ostre kotwice. Polecam na płytkie zatoki.'),
(7, 2, 4, 'Hamulec działa płynnie i precyzyjnie, jedyny minus to brak zapasowej szpuli w pudełku.'),
(13, 2, 5, 'Przetrwała 4 godziny ulewy na Zalewie Zegrzyńskim i w środku zupełnie sucho.');
