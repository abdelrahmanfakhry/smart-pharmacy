/* ============================================================================
   Legacy import – step 2: data from legacy/php/software_engg.sql (MariaDB 10.4 dump,
   generated 2026-04-09), converted to T-SQL. Run after 03-legacy-staging.sql.
   ========================================================================== */
USE [SmartPharmacy];
GO
SET NOCOUNT ON;

-- categories
INSERT INTO legacy.categories ([id], [name], [slug], [image_path], [image_name], [description], [sort_order], [is_active], [created_at]) VALUES (1, N'General Medicines', N'general_purpose', N'general_purpose_meds.jpg', N'general_purpose_meds.jpg', N'Pain relief, cold, fever and daily essentials.', 1, 1, N'2026-03-07 17:45:39');
INSERT INTO legacy.categories ([id], [name], [slug], [image_path], [image_name], [description], [sort_order], [is_active], [created_at]) VALUES (2, N'Personal Care', N'personal_care', N'toothbrush-soap-bath-bomb-pink-salt-cosmetics-products-white-background_23-2147818067.jpg', N'toothbrush-soap-bath-bomb-pink-salt-cosmetics-products-white-background_23-2147818067.jpg', N'Hair, skin and hygiene care products.', 2, 1, N'2026-03-07 17:45:39');
INSERT INTO legacy.categories ([id], [name], [slug], [image_path], [image_name], [description], [sort_order], [is_active], [created_at]) VALUES (3, N'Medical Equipment', N'medical_equipments', N'medical equipments.jpg', N'medical equipments.jpg', N'Thermometers, masks and monitoring tools.', 3, 1, N'2026-03-07 17:45:39');
INSERT INTO legacy.categories ([id], [name], [slug], [image_path], [image_name], [description], [sort_order], [is_active], [created_at]) VALUES (4, N'Health Condition Based', N'health_conditions', N'hands-cardiology_23-2147661828.jpg', N'hands-cardiology_23-2147661828.jpg', N'Products grouped by specific health needs.', 4, 1, N'2026-03-07 17:45:39');
INSERT INTO legacy.categories ([id], [name], [slug], [image_path], [image_name], [description], [sort_order], [is_active], [created_at]) VALUES (5, N'Homeopathy', N'homeopathy', N'medical-treatment_23-2148108989.jpg', N'medical-treatment_23-2148108989.jpg', N'Alternative care and homeopathy products.', 5, 1, N'2026-03-07 17:45:39');
INSERT INTO legacy.categories ([id], [name], [slug], [image_path], [image_name], [description], [sort_order], [is_active], [created_at]) VALUES (7, N'Wellness Essentials', N'wellness_essentials', N'ss-pharmaceuticals-pills-drugs-medical-health.jpg', NULL, N'Daily wellness picks, supplements and routine essentials.', 6, 1, N'2026-03-07 18:15:31');

-- customer
INSERT INTO legacy.customer ([c_email], [c_username], [c_fname], [c_lname], [c_password], [c_address], [c_phnno], [city], [country], [zip_code], [created_at]) VALUES (N'demo@smartpharmacy.com', N'demo_user', N'Demo', N'User', N'123456', N'8 Nasr Street', N'01011111111', N'Cairo', N'Egypt', N'11765', N'2026-03-07 13:27:23');
INSERT INTO legacy.customer ([c_email], [c_username], [c_fname], [c_lname], [c_password], [c_address], [c_phnno], [city], [country], [zip_code], [created_at]) VALUES (N'sara@test.com', N'sara', N'Sara', N'Mahmoud', N'123456', N'12 University St', N'01022222222', N'Mansoura', N'Egypt', N'35516', N'2026-03-07 13:27:23');

-- diseases
INSERT INTO legacy.diseases ([dis_id], [disease]) VALUES (1, N'Common Cold');
INSERT INTO legacy.diseases ([dis_id], [disease]) VALUES (2, N'Viral Fever');
INSERT INTO legacy.diseases ([dis_id], [disease]) VALUES (3, N'Flu');
INSERT INTO legacy.diseases ([dis_id], [disease]) VALUES (4, N'Sinus Infection');

-- editorial
INSERT INTO legacy.editorial ([id], [a_name], [a_ct], [created_at]) VALUES (1, N'How to Store Medicines Safely', N'Keep medicines away from direct sunlight and heat. Check expiry dates regularly and keep tablets in dry conditions.', N'2026-03-07 13:27:23');
INSERT INTO legacy.editorial ([id], [a_name], [a_ct], [created_at]) VALUES (2, N'When to Visit a Doctor', N'If symptoms persist or become severe, contact a healthcare professional instead of relying on self-medication.', N'2026-03-07 13:27:23');

-- medical_info
INSERT INTO legacy.medical_info ([id], [cust_id], [ongoing_meds], [medical_cond], [allergies], [age], [weight], [height], [blood_grp], [created_at]) VALUES (1, N'demo@smartpharmacy.com', N'Vitamin C', N'Seasonal flu', N'paracetamol', 24, 62.50, 168.00, N'A+', N'2026-03-07 13:27:23');
INSERT INTO legacy.medical_info ([id], [cust_id], [ongoing_meds], [medical_cond], [allergies], [age], [weight], [height], [blood_grp], [created_at]) VALUES (2, N'sara@test.com', N'None', N'Migraine', N'menthol', 22, 55.00, 165.00, N'O+', N'2026-03-07 13:27:23');

-- orders
INSERT INTO legacy.orders ([id], [cust_id], [customer_name], [address], [date], [order_no], [total], [item_name], [price], [qty], [total_price], [pid], [status], [updated_at]) VALUES (1, N'demo@smartpharmacy.com', N'Demo User', N'8 Nasr Street', N'2026-03-01 08:30:00', 500001, 128.000, N'Calpol 650 mg tablet', 30.000, 2, 60.000, N'p101', N'pending', N'2026-03-07 23:44:01');
INSERT INTO legacy.orders ([id], [cust_id], [customer_name], [address], [date], [order_no], [total], [item_name], [price], [qty], [total_price], [pid], [status], [updated_at]) VALUES (2, N'demo@smartpharmacy.com', N'Demo User', N'8 Nasr Street', N'2026-03-01 08:30:00', 500001, 128.000, N'Dabur Honitus Herbal Remedy', 98.000, 1, 98.000, N'p101', N'pending', N'2026-03-07 23:44:01');
INSERT INTO legacy.orders ([id], [cust_id], [customer_name], [address], [date], [order_no], [total], [item_name], [price], [qty], [total_price], [pid], [status], [updated_at]) VALUES (3, N'sara@test.com', N'Sara Mahmoud', N'12 University St', N'2026-03-03 13:45:00', 500002, 270.000, N'Dabur Almond Shampoo', 270.000, 1, 270.000, N'p103', N'pending', N'2026-03-07 23:44:01');
INSERT INTO legacy.orders ([id], [cust_id], [customer_name], [address], [date], [order_no], [total], [item_name], [price], [qty], [total_price], [pid], [status], [updated_at]) VALUES (4, N'demo@smartpharmacy.com', N'Demo User', N'8 Nasr Street', N'2026-03-07 21:10:49', 2026030790, 30.000, N'Calpol 650 mg tablet', 30.000, 1, 30.000, N'p101', N'pending', N'2026-03-07 23:44:01');
INSERT INTO legacy.orders ([id], [cust_id], [customer_name], [address], [date], [order_no], [total], [item_name], [price], [qty], [total_price], [pid], [status], [updated_at]) VALUES (5, N'demo@smartpharmacy.com', N'Demo User', N'8 Nasr Street', N'2026-03-07 21:10:49', 2026030790, 370.000, N'Vicks Cough Drops Honey Flavour', 185.000, 2, 370.000, N'p101', N'confirmed', N'2026-03-07 23:46:50');
INSERT INTO legacy.orders ([id], [cust_id], [customer_name], [address], [date], [order_no], [total], [item_name], [price], [qty], [total_price], [pid], [status], [updated_at]) VALUES (6, N'demo@smartpharmacy.com', N'Demo User', N'8 Nasr Street', N'2026-03-08 00:24:27', 2026030837, 60.000, N'Calpol 650 mg tablet', 30.000, 2, 60.000, N'p101', N'pending', N'2026-03-08 00:24:27');
INSERT INTO legacy.orders ([id], [cust_id], [customer_name], [address], [date], [order_no], [total], [item_name], [price], [qty], [total_price], [pid], [status], [updated_at]) VALUES (7, N'demo@smartpharmacy.com', N'Demo User', N'8 Nasr Street', N'2026-03-08 21:34:45', 2026030863, 468.000, N'Scalpe Plus Expert Anti Dandruff Shampoo', 234.000, 2, 468.000, N'p101', N'pending', N'2026-03-08 21:34:45');

-- pharmacy
INSERT INTO legacy.pharmacy ([p_id], [p_username], [p_name], [p_email], [p_password], [is_admin], [p_address], [p_city], [p_zipcode], [p_phno], [latitude], [longitude], [maps_url], [created_at]) VALUES (N'p101', N'medicare_hub', N'Medicare Hub Pharmacy', N'pharmacy@smartpharmacy.com', N'123456', 0, N'15 Tahrir Street', N'Cairo', N'11511', N'01000000001', 30.27107840, 31.51953920, N'https://www.google.com/maps?q=30.27107840,31.51953920', N'2026-03-07 13:27:23');
INSERT INTO legacy.pharmacy ([p_id], [p_username], [p_name], [p_email], [p_password], [is_admin], [p_address], [p_city], [p_zipcode], [p_phno], [latitude], [longitude], [maps_url], [created_at]) VALUES (N'p102', N'health_plus', N'Health Plus Pharmacy', N'healthplus@smartpharmacy.com', N'123456', 0, N'22 Sea Road', N'Alexandria', N'21500', N'01000000002', NULL, NULL, NULL, N'2026-03-07 13:27:23');
INSERT INTO legacy.pharmacy ([p_id], [p_username], [p_name], [p_email], [p_password], [is_admin], [p_address], [p_city], [p_zipcode], [p_phno], [latitude], [longitude], [maps_url], [created_at]) VALUES (N'p103', N'care_first', N'Care First Pharmacy', N'carefirst@smartpharmacy.com', N'123456', 0, N'7 El Gomhoria St', N'Mansoura', N'35511', N'01000000003', NULL, NULL, NULL, N'2026-03-07 13:27:23');
INSERT INTO legacy.pharmacy ([p_id], [p_username], [p_name], [p_email], [p_password], [is_admin], [p_address], [p_city], [p_zipcode], [p_phno], [latitude], [longitude], [maps_url], [created_at]) VALUES (N'p999', N'admin_panel', N'Smart Pharmacy Admin', N'admin@smartpharmacy.com', N'123456', 1, N'Admin Office', N'Cairo', N'11511', N'01099999999', NULL, NULL, NULL, N'2026-03-08 21:56:10');

-- products
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm101', N'p101', N'Dabur Honitus Herbal Remedy', N'bottle of 200 ml syrup', 40, N'syrup', 98.00, N'Dabur India Ltd.', N'Tulsi, Yashti, Kantakari, Banaphsa, Shunthi, Pippali, Vasa', N'Herbal syrup for cough and throat irritation.', N'2020-10-16', N'general_purpose', N'image1.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm102', N'p101', N'Himalaya Respiratory Wellness Tulsi Syrup', N'bottle of 200 ml syrup', 28, N'syrup', 90.00, N'Himalaya', N'Tulsi blend', N'Supportive syrup for seasonal cold and cough.', N'2020-10-16', N'general_purpose', N'image2.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm103', N'p101', N'Crocin Cold And Flu Max', N'strip of 10 tablets', 18, N'tablets', 65.00, N'GSK', N'paracetamol, caffeine, phenylephrine', N'Tablet for cold, headache and fever relief.', N'2020-10-10', N'general_purpose', N'crocin-cold-flu-max-tablet.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm104', N'p101', N'Vicks Cough Drops Honey Flavour', N'jar of 190 lozenges', 33, N'lozenges', 185.00, N'Procter and Gamble', N'menthol, eucalyptus oil', N'Lozenges for cough soothing.', N'2020-10-12', N'general_purpose', N'image4.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm105', N'p101', N'Calpol 650 mg tablet', N'strip of 15 tablets', 14, N'tablets', 30.00, N'GlaxoSmithKline Pharmaceuticals Ltd', N'paracetamol', N'Pain relief and fever reducer.', N'2020-10-08', N'general_purpose', N'image5.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm106', N'p101', N'Parachute Coconut Hair Oil', N'bottle of 600 ml', 25, N'oil', 225.00, N'Marico Ltd', N'coconut', N'Hair oil enriched with vitamin E.', N'2020-10-08', N'personal_care', N'pc1.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm107', N'p101', N'Scalpe Plus Expert Anti Dandruff Shampoo', N'bottle of 75 ml', 21, N'shampoo', 234.00, N'Glenmark Pharmaceuticals Ltd', N'Ketoconazole', N'Used in treatment of dandruff.', N'2020-10-01', N'personal_care', N'pc2.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm108', N'p101', N'Dr Juneja Cough Rahat Ayurvedic Syrup', N'bottle of 100 ml', 17, N'syrup', 93.00, N'Divisa Herbal Care Pvt Ltd', N'Herbal extract blend', N'Helps in treatment of cough and congestion.', N'2020-10-08', N'general_purpose', N'image5.png');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm109', N'p102', N'Dencorub Menthol Gel', N'220 g tub', 12, N'gel', 150.00, N'Dencorub', N'menthol, methylsalicylate, camphor', N'Pain relief gel.', N'2020-08-14', N'general_purpose', N'deno.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm110', N'p102', N'Eucalyptus Oil', N'250 ml bottle', 19, N'essential oil', 98.00, N'Nilgiri', N'Eucalyptus essential oil', N'Antiseptic and aromatic oil.', N'2020-09-11', N'personal_care', N'euca.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm111', N'p102', N'Dispirin Tablets', N'300 mg strip', 26, N'tablet', 56.00, N'Dispirin', N'NSAID', N'Reduction of temperature in feverishness and colds.', N'2020-06-17', N'general_purpose', N'dis.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm112', N'p103', N'Mucosolvan', N'100 ml bottle', 31, N'syrup', 112.00, N'Mucosolvan', N'Ambroxol hydrochloride', N'Helps treat cough with phlegm.', N'2020-10-01', N'general_purpose', N'muco.png');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm113', N'p103', N'Dabur Almond Shampoo', N'350 ml bottle', 22, N'shampoo', 270.00, N'Dabur', N'Almond extract', N'Strengthens hair fibres.', N'2020-10-09', N'personal_care', N'dabsh.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm114', N'p103', N'Boroplus Cream', N'40 ml tube', 29, N'cream', 68.00, N'Boro Plus', N'Natural herbs', N'Antiseptic and moisturising cream.', N'2020-10-01', N'personal_care', N'boro.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm115', N'p101', N'Pulse Oximeter', N'single device', 9, N'device', 799.00, N'HealthTrack', N'digital sensor', N'Portable oxygen saturation monitor.', N'2023-06-01', N'medical_equipments', N'image6.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm116', N'p102', N'Infrared Thermometer', N'single device', 7, N'device', 950.00, N'MediTemp', N'infrared sensor', N'Non-contact body thermometer.', N'2023-08-10', N'medical_equipments', N'ther.jpg');
INSERT INTO legacy.products ([id], [pharmacy_id], [med_name], [med_qty_type], [med_qty], [med_type], [price], [company], [chemicals], [description], [mfd_date], [category], [image_name]) VALUES (N'm117', N'p103', N'Surgical Mask Pack', N'pack of 50 masks', 50, N'mask', 120.00, N'SafeCare', N'3-ply fabric', N'Disposable protective masks.', N'2023-04-15', N'medical_equipments', N'mask.jpg');

-- symptoms
INSERT INTO legacy.symptoms ([id], [symptoms]) VALUES (1, N'runny nose');
INSERT INTO legacy.symptoms ([id], [symptoms]) VALUES (2, N'sore throat');
INSERT INTO legacy.symptoms ([id], [symptoms]) VALUES (3, N'body ache');
INSERT INTO legacy.symptoms ([id], [symptoms]) VALUES (4, N'mild headache');
INSERT INTO legacy.symptoms ([id], [symptoms]) VALUES (5, N'cough');
INSERT INTO legacy.symptoms ([id], [symptoms]) VALUES (6, N'fatigue');

-- symp_dis_relation
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (1, 1, 1, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (2, 2, 1, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (3, 5, 1, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (4, 6, 1, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (5, 3, 2, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (6, 4, 2, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (7, 6, 2, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (8, 1, 3, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (9, 3, 3, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (10, 4, 3, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (11, 5, 3, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (12, 1, 4, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (13, 2, 4, N'fever less than 100.4 F');
INSERT INTO legacy.symp_dis_relation ([relation_id], [id], [dis_id], [main_symp]) VALUES (14, 4, 4, N'fever less than 100.4 F');

GO
