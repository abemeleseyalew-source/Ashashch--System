/* ============================================================
   Ashashach — main.js  ( JS, no dependencies)
   ============================================================ */

/* ---- Language Translations ---- */
const TRANSLATIONS = {
  en: {
    'Dashboard':'Dashboard','Users':'Users','Properties':'Properties',
    'Transactions':'Transactions','Messages':'Messages','Buy Requests':'Buy Requests',
    'My Profile':'My Profile','Logout':'Logout','Profile':'Profile',
    'Admin Dashboard':'Admin Dashboard','Control Center':'Control Center',
    'Total Users':'Total Users','Escrow Active':'Escrow Active',
    'Commission Earned':'Commission Earned',
    'Active Escrow Transactions':'Active Escrow Transactions',
    'Approved — Waiting Escrow Payment Confirmation':'Approved — Waiting Escrow Payment Confirmation',
    'Pending Land Approvals':'Pending Land Approvals',
    'New Buyer Requests':'New Buyer Requests',
    'Recent Registrations':'Recent Registrations',
    'Recent Completed Sales':'Recent Completed Sales',
    'Manage Properties':'Manage Properties','Manage Users':'Manage Users',
    'Transactions & Escrow':'Transactions & Escrow',
    'Commission Rate':'Commission Rate','Completed Transactions':'Completed Transactions',
    'All Status':'All Status','Pending Approval':'Pending Approval',
    'Pending Sale':'Pending Sale','Sold':'Sold','Rejected':'Rejected',
    'All Users':'All Users','Sellers':'Sellers','Buyers':'Buyers','Blocked':'Blocked',
    'Seller Dashboard':'Seller Dashboard','Add Land':'Add Land',
    'My Lands':'My Lands','Requests':'Requests','Earnings':'Earnings',
    'Total Listings':'Total Listings','Buyer Requests':'Buyer Requests',
    'Escrow In Progress':'Escrow In Progress','Total Earned':'Total Earned',
    'Property Status Overview':'Property Status Overview',
    'Recent Listings':'Recent Listings','Recent Requests':'Recent Requests',
    'Commission Calculator':'Commission Calculator',
    'Post New Land':'Post New Land','Welcome back':'Welcome back',
    'Funds held by admin':'Funds held by admin',
    'need your review':'need your review','Awaiting admin':'Awaiting admin',
    'active':'active','sold':'sold',
    'Add New Land':'Add New Land','Land Title':'Land Title',
    'Location':'Location','Price (ETB)':'Price (ETB)',
    'Size':'Size','Land Type':'Land Type','Description':'Description',
    'Upload Image':'Upload Image','Upload Document':'Upload Document',
    'Submit Listing':'Submit Listing',
    'Edit Profile':'Edit Profile','Full Name':'Full Name',
    'Email':'Email','Phone':'Phone','New Password':'New Password',
    'Confirm Password':'Confirm Password','Save Changes':'Save Changes',
    'My Earnings':'My Earnings','Total Payout':'Total Payout',
    'Completed Sales':'Completed Sales','Pending':'Pending','Approved':'Approved',
    'Notify Seller':'Notify Seller','Approve':'Approve','Reject':'Reject',
    'Payment Held':'Payment Held','Transfer in Progress':'Transfer in Progress',
    'Ownership Verified':'Ownership Verified',
    'Buyer Dashboard':'Buyer Dashboard','Favorites':'Favorites',
    'My Requests':'My Requests','Total Requests':'Total Requests',
    'Unread Messages':'Unread Messages',
    'Notifications':'Notifications','Search':'Search','Clear':'Clear',
    'No lands found':'No lands found','Try adjusting your filters.':'Try adjusting your filters.',
    'Location or Title':'Location or Title','Min Price (ETB)':'Min Price (ETB)',
    'Max Price (ETB)':'Max Price (ETB)','Type':'Type',
    'All Types':'All Types','Residential':'Residential','Commercial':'Commercial',
    'Agricultural':'Agricultural','Industrial':'Industrial',
    'Details':'Details','Welcome':'Welcome',
    'Favorite Lands':'Favorite Lands','No favorites yet':'No favorites yet',
    'Browse Lands':'Browse Lands','Member Since':'Member Since','Region':'Region',
    'View All':'View All','Manage':'Manage','Review Now':'Review Now',
    'Approve Now':'Approve Now','Verify':'Verify','Confirm Escrow':'Confirm Escrow',
    'Verify Doc':'Verify Doc',
    'No active escrow transactions.':'No active escrow transactions.',
    'No pending land approvals.':'No pending land approvals.',
    'No new buyer requests.':'No new buyer requests.',
    'No users yet.':'No users yet.','No completed sales yet.':'No completed sales yet.',
    'No listings yet.':'No listings yet.','No requests yet.':'No requests yet.',
    'Cancel':'Cancel',
    'Land Price (ETB)':'Land Price (ETB)','You Receive':'You Receive','commission':'commission',
    'Update':'Update','Delete':'Delete','Block':'Block','Unblock':'Unblock',
    'Send':'Send','Back':'Back',
    'Conversations':'Conversations','No conversations yet.':'No conversations yet.',
    'Select a conversation to start chatting':'Select a conversation to start chatting',
    'Recent Updates':'Recent Updates','No updates yet.':'No updates yet.',
    'Verified Seller':'Verified Seller',
    'Image':'Image','Title':'Title','Seller':'Seller','Price':'Price',
    'Status':'Status','Actions':'Actions','No properties found.':'No properties found.',
    'Search title or seller...':'Search title or seller...','Filter':'Filter',
    'Name':'Name','Role':'Role','Joined':'Joined','No users found.':'No users found.',
    'Search users...':'Search users...',
    'Buyer':'Buyer','Property':'Property','Sale Price':'Sale Price',
    'Commission':'Commission','Seller Payout':'Seller Payout','Date':'Date',
    'No transactions yet.':'No transactions yet.',
    'All Requests':'All Requests','Escrow':'Escrow','Transfer':'Transfer',
    'Release Funds':'Release Funds','No requests found.':'No requests found.',
    'Inbox':'Inbox','No messages yet.':'No messages yet.',
    'Type a message...':'Type a message...',
    'My Listings':'My Listings','No listings found.':'No listings found.',
    'Payout History':'Payout History','No payouts yet.':'No payouts yet.',
    'View Requests':'View Requests',
  },
  am: {
    'Dashboard':'\u12f3\u123d\u1266\u122d\u12f5','Users':'\u1270\u1328\u1243\u121a\u12c8\u127d','Properties':'\u1295\u1265\u1228\u1276\u127d',
    'Transactions':'\u130d\u1262\u12ee\u1276\u127d','Messages':'\u1218\u120d\u12d5\u12ad\u1276\u127d','Buy Requests':'\u12e8\u130d\u12a2 \u1325\u12eb\u1244\u12c8\u127d',
    'My Profile':'\u1218\u1308\u1208\u132b\u12ee','Logout':'\u12c8\u1323','Profile':'\u1218\u1308\u1208\u132b',
    'Admin Dashboard':'\u12e8\u12a0\u12f5\u121a\u1295 \u12f3\u123d\u1266\u122d\u12f5','Control Center':'\u12e8\u1245\u1325\u1325\u122d \u121b\u12d5\u12a8\u120d',
    'Total Users':'\u1328\u12ad\u120b\u120b \u1270\u1328\u1243\u121a\u12c8\u127d','Escrow Active':'\u12a4\u1235\u12ad\u122e \u1295\u1241 \u1290\u12cd',
    'Commission Earned':'\u12e8\u1270\u1308\u129b \u12ae\u121a\u123d\u1295',
    'Active Escrow Transactions':'\u1295\u1241 \u12e8\u12a4\u1235\u12ad\u122e \u130d\u1262\u12ee\u1276\u127d',
    'Approved — Waiting Escrow Payment Confirmation':'\u1338\u12f5\u12cb\u120d \u2014 \u12e8\u12a4\u1235\u12ad\u122e \u12ad\u1348\u12eb \u121b\u1228\u130b\u1308\u132b \u12ed\u1328\u12ed\u1243\u120d',
    'Pending Land Approvals':'\u1338\u12f0\u1245 \u12e8\u121a\u1328\u12d0\u1241 \u1295\u1265\u1228\u1276\u127d',
    'New Buyer Requests':'\u12a0\u12f2\u1235 \u12e8\u1308\u12a2 \u1325\u12eb\u1244\u12c8\u127d',
    'Recent Registrations':'\u12e8\u1245\u122d\u1265 \u130a\u12c8 \u121d\u12d8\u1308\u263b\u12c8\u127d',
    'Recent Completed Sales':'\u12e8\u1245\u122d\u1265 \u130a\u12c8 \u12e8\u1270\u1328\u1293\u1240\u1241 \u123d\u12eb\u1276\u127d',
    'Manage Properties':'\u1295\u1265\u1228\u1276\u127d\u1295 \u12a0\u1235\u1270\u12f3\u12f5\u122d',
    'Manage Users':'\u1270\u1328\u1243\u121a\u12c8\u127d\u1295 \u12a0\u1235\u1270\u12f3\u12f5\u122d',
    'Transactions & Escrow':'\u130d\u1262\u12ee\u1276\u127d \u12a5\u1293 \u12a4\u1235\u12ad\u122e',
    'Commission Rate':'\u12e8\u12ae\u121a\u123d\u1295 \u1218\u1338\u1295',
    'Completed Transactions':'\u12e8\u1270\u1328\u1293\u1240\u1241 \u130d\u1262\u12ee\u1276\u127d',
    'All Status':'\u1201\u1209\u121d \u1201\u1290\u1273','Pending Approval':'\u1338\u12f0\u1245 \u1260\u121a\u1328\u12d0\u1245',
    'Pending Sale':'\u123d\u12eb\u127d \u1260\u121a\u1328\u12d0\u1245','Sold':'\u1270\u123b\u1327\u120d','Rejected':'\u12cd\u12f5\u1245 \u1206\u1327\u120d',
    'All Users':'\u1201\u1209\u121d \u1270\u1328\u1243\u121a\u12c8\u127d','Sellers':'\u123b\u1276\u127d','Buyers':'\u1308\u12a2\u12c8\u127d','Blocked':'\u12e8\u1273\u1308\u12f1',
    'Seller Dashboard':'\u12e8\u123b\u127d \u12f3\u123d\u1266\u122d\u12f5','Add Land':'\u1218\u122c\u1275 \u1328\u121d\u122d',
    'My Lands':'\u1218\u122c\u1276\u127d\u127e','Requests':'\u1325\u12eb\u1244\u12c8\u127d','Earnings':'\u1308\u1262',
    'Total Listings':'\u1328\u12ad\u120b\u120b \u12dd\u122d\u12dd\u122d\u12c8\u127d','Buyer Requests':'\u12e8\u1308\u12a2 \u1325\u12eb\u1244\u12c8\u127d',
    'Escrow In Progress':'\u12a4\u1235\u12ad\u122e \u1260\u1202\u12f0\u1275 \u120b\u12ed','Total Earned':'\u1328\u12ad\u120b\u120b \u1308\u1262',
    'Property Status Overview':'\u12e8\u1295\u1265\u1228\u1275 \u1201\u1290\u1273 \u121b\u1328\u1243\u1208\u12eb',
    'Recent Listings':'\u12e8\u1245\u122d\u1265 \u130a\u12c8 \u12dd\u122d\u12dd\u122d\u12c8\u127d','Recent Requests':'\u12e8\u1245\u122d\u1265 \u130a\u12c8 \u1325\u12eb\u1244\u12c8\u127d',
    'Commission Calculator':'\u12e8\u12ae\u121a\u123d\u1295 \u1202\u1233\u1265',
    'Post New Land':'\u12a0\u12f2\u1235 \u1218\u122c\u1275 \u1208\u1245\u1245','Welcome back':'\u12a5\u1295\u12b3\u1295 \u12f0\u1205\u1293 \u1218\u1328\u1271',
    'Funds held by admin':'\u1308\u1295\u12d8\u1261 \u1260\u12a0\u12f5\u121a\u1295 \u12d8\u1295\u12f5 \u1270\u12ed\u1327\u120d',
    'need your review':'\u130d\u121d\u1308\u121b \u12eb\u1235\u1348\u120d\u130b\u127e\u12c8\u120d','Awaiting admin':'\u12a0\u12f5\u121a\u1295 \u12ed\u1328\u12ed\u1243\u1209',
    'active':'\u1295\u1241','sold':'\u1270\u123b\u1327\u120d',
    'Add New Land':'\u12a0\u12f2\u1235 \u1218\u122c\u1275 \u1328\u121d\u122d','Land Title':'\u12e8\u1218\u122c\u1275 \u122d\u12d5\u1235',
    'Location':'\u12a0\u12ab\u1263\u1262','Price (ETB)':'\u12cb\u130b (\u1265\u122d)',
    'Size':'\u1235\u134b\u1275','Land Type':'\u12e8\u1218\u122c\u1275 \u12a0\u12ed\u1290\u1275','Description':'\u1218\u130d\u1208\u132b',
    'Upload Image':'\u134e\u1276 \u1328\u1295','Upload Document':'\u1230\u1290\u12f5 \u1328\u1295',
    'Submit Listing':'\u12dd\u122d\u12dd\u122d \u12a0\u1235\u1308\u1263',
    'Edit Profile':'\u1218\u1308\u1208\u132b \u12a0\u122d\u1275\u12d5','Full Name':'\u121d\u1209 \u1235\u121d',
    'Email':'\u12a2\u121c\u12ed\u120d','Phone':'\u1235\u120d\u12ad','New Password':'\u12a0\u12f2\u1235 \u12e8\u12ed\u1208\u134d \u1243\u120d',
    'Confirm Password':'\u12e8\u12ed\u1208\u134d \u1243\u120d \u12a0\u1228\u130b\u130d\u1325','Save Changes':'\u1208\u12cd\u1276\u127d\u1295 \u12a0\u1235\u1240\u121d\u1325',
    'My Earnings':'\u1308\u1262\u12ee','Total Payout':'\u1328\u12ad\u120b\u120b \u12ad\u1348\u12eb',
    'Completed Sales':'\u12e8\u1270\u1328\u1293\u1240\u1241 \u123d\u12eb\u1276\u127d',
    'Pending':'\u1260\u1202\u12f0\u1275 \u120b\u12ed','Approved':'\u1338\u12f5\u12cb\u120d',
    'Notify Seller':'\u123b\u127d\u1295 \u12eb\u1233\u12c8\u1241','Approve':'\u12eb\u1338\u12f5\u1241','Reject':'\u12cd\u12f5\u1245 \u12eb\u12f5\u122d\u1309',
    'Payment Held':'\u12ad\u1348\u12eb \u1270\u12ed\u1327\u120d','Transfer in Progress':'\u12dd\u12cd\u12cd\u122d \u1260\u1202\u12f0\u1275 \u120b\u12ed',
    'Ownership Verified':'\u1263\u1208\u12d8\u1275\u1290\u1275 \u1270\u1228\u130b\u130d\u1327\u120d',
    'Buyer Dashboard':'\u12e8\u1308\u12a2 \u12f3\u123d\u1266\u122d\u12f5','Favorites':'\u1270\u12c8\u12f3\u1276\u127d\u127e',
    'My Requests':'\u1325\u12eb\u1244\u12c8\u127d\u127e','Total Requests':'\u1328\u12ad\u120b\u120b \u1325\u12eb\u1244\u12c8\u127d',
    'Unread Messages':'\u12eb\u120d\u1270\u1290\u1260\u1261 \u1218\u120d\u12d5\u12ad\u1276\u127d',
    'Notifications':'\u121b\u1233\u12c8\u1242\u12eb\u12c8\u127d','Search':'\u134c\u120d\u130d','Clear':'\u12a0\u1338\u12f3',
    'No lands found':'\u1218\u122c\u1275 \u12a0\u120d\u1270\u1308\u129b\u121d','Try adjusting your filters.':'\u134d\u120d\u1270\u122e\u127d\u1295 \u12ed\u1240\u12ed\u1229\u1362',
    'Location or Title':'\u12a0\u12ab\u1263\u1262 \u12c8\u12ed\u121d \u122d\u12d5\u1235','Min Price (ETB)':'\u12dd\u1245\u1270\u129b \u12cb\u130b (\u1265\u122d)',
    'Max Price (ETB)':'\u12a8\u134d\u1270\u129b \u12cb\u130b (\u1265\u122d)','Type':'\u12a0\u12ed\u1290\u1275',
    'All Types':'\u1201\u1209\u121d \u12a0\u12ed\u1290\u1276\u127d','Residential':'\u1218\u1293\u1230\u122a\u12eb','Commercial':'\u1295\u130d\u12f5',
    'Agricultural':'\u130d\u1265\u122d\u1293','Industrial':'\u12a2\u1295\u12f1\u1235\u1275\u122a',
    'Details':'\u12dd\u122d\u12dd\u122d','Welcome':'\u12a5\u1295\u12b3\u1295 \u12f0\u1205\u1293 \u1218\u1328\u1271',
    'Favorite Lands':'\u1270\u12c8\u12f3\u1275 \u1218\u122c\u1276\u127d','My Profile':'\u1218\u1308\u1208\u132b\u12ee',
    'No favorites yet':'\u1270\u12c8\u12f3\u1276\u127d \u12e8\u1209\u121d',
    'Browse Lands':'\u1218\u122c\u1276\u127d\u1295 \u12eb\u1235\u1231',
    'Member Since':'\u12a0\u1263\u120d \u12a8\u1206\u1291','Region':'\u12ad\u120d\u120d',
    'View All':'\u1201\u1209\u1295\u121d \u12ed\u1218\u120d\u12a8\u1271','Manage':'\u12a0\u1235\u1270\u12f3\u12f5\u122d','Review Now':'\u12a0\u1201\u1295 \u12ed\u1308\u121d\u130d\u121e\u1275',
    'Approve Now':'\u12a0\u1201\u1295 \u12eb\u1338\u12f5\u1241','Verify':'\u12eb\u1228\u130b\u130d\u1321','Confirm Escrow':'\u12a4\u1235\u12ad\u122e \u12eb\u1228\u130b\u130d\u1321',
    'Verify Doc':'\u1230\u1290\u12f5 \u12eb\u1228\u130b\u130d\u1321',
    'No active escrow transactions.':'\u1295\u1241 \u12e8\u12a4\u1235\u12ad\u122e \u130d\u1262\u12ee\u1276\u127d \u12e8\u1209\u121d\u1362',
    'No pending land approvals.':'\u1338\u12f0\u1245 \u12e8\u121a\u1328\u12d0\u1241 \u1295\u1265\u1228\u1276\u127d \u12e8\u1209\u121d\u1362',
    'No new buyer requests.':'\u12a0\u12f2\u1235 \u12e8\u1308\u12a2 \u1325\u12eb\u1244\u12c8\u127d \u12e8\u1209\u121d\u1362',
    'No users yet.':'\u1270\u1328\u1243\u121a\u12c8\u127d \u12e8\u1209\u121d\u1362','No completed sales yet.':'\u12e8\u1270\u1328\u1293\u1240\u1241 \u123d\u12eb\u1276\u127d \u12e8\u1209\u121d\u1362',
    'No listings yet.':'\u12dd\u122d\u12dd\u122d\u12c8\u127d \u12e8\u1209\u121d\u1362','No requests yet.':'\u1325\u12eb\u1244\u12c8\u127d \u12e8\u1209\u121d\u1362',
    'Cancel':'\u1230\u122d\u12d5',
    'Land Price (ETB)':'\u12e8\u1218\u122c\u1275 \u12cb\u130b (\u1265\u122d)','You Receive':'\u12e8\u121a\u1240\u1260\u1209\u1275','commission':'\u12ae\u121a\u123d\u1295',
    'Update':'\u12a0\u12d8\u121d\u1295','Delete':'\u1230\u122d\u12d5','Block':'\u12a0\u130d\u12f5','Unblock':'\u134d\u1240\u12f5',
    'Send':'\u120b\u12ad','Back':'\u1270\u1218\u1208\u1235',
    'Conversations':'\u12cd\u12ed\u12ed\u1276\u127d','No conversations yet.':'\u12cd\u12ed\u12ed\u1276\u127d \u12e8\u1209\u121d\u1362',
    'Select a conversation to start chatting':'\u12cd\u12ed\u12ed\u1275 \u1208\u1218\u1300\u1218\u122d \u12ed\u121d\u1228\u1321',
    'Recent Updates':'\u12e8\u1245\u122d\u1265 \u130a\u12c8 \u12dd\u121b\u1290\u12c8\u127d','No updates yet.':'\u12dd\u121b\u1290\u12c8\u127d \u12e8\u1209\u121d\u1362',
    'Verified Seller':'\u12e8\u1270\u1228\u130b\u1308\u1320 \u123b\u127d',
    'Image':'\u134e\u1276','Title':'\u122d\u12d5\u1235','Seller':'\u123b\u127d','Price':'\u12cb\u130b',
    'Status':'\u1201\u1290\u1273','Actions':'\u12a5\u122d\u121d\u1303\u12c8\u127d','No properties found.':'\u1295\u1265\u1228\u1275 \u12a0\u120d\u1270\u1308\u129b\u121d\u1362',
    'Search title or seller...':'\u122d\u12d5\u1235 \u12c8\u12ed\u121d \u123b\u127d \u12ed\u134c\u120d\u130d\u1362\u1362\u1362','Filter':'\u12a0\u1323\u1262',
    'Name':'\u1235\u121d','Role':'\u130d\u12f0\u122e','Joined':'\u12e8\u1270\u1240\u1260\u1240\u1260\u1260\u1275','No users found.':'\u1270\u1328\u1243\u121a\u12c8\u127d \u12a0\u120d\u1270\u1308\u129b\u121d\u1362',
    'Search users...':'\u1270\u1328\u1243\u121a\u12c8\u127d \u12ed\u134c\u120d\u130d\u1362\u1362\u1362',
    'Buyer':'\u1308\u12a2','Property':'\u1295\u1265\u1228\u1275','Sale Price':'\u12e8\u123d\u12eb\u1275 \u12cb\u130b',
    'Commission':'\u12ae\u121a\u123d\u1295','Seller Payout':'\u12e8\u123b\u127d \u12ad\u1348\u12eb','Date':'\u1240\u1295',
    'No transactions yet.':'\u130d\u1262\u12ee\u1276\u127d \u12e8\u1209\u121d\u1362',
    'All Requests':'\u1201\u1209\u121d \u1325\u12eb\u1244\u12c8\u127d','Escrow':'\u12a4\u1235\u12ad\u122e','Transfer':'\u12dd\u12cd\u12cd\u122d',
    'Release Funds':'\u1308\u1295\u12d8\u1261 \u1208\u1240\u1245','No requests found.':'\u1325\u12eb\u1244\u12c8\u127d \u12a0\u120d\u1270\u1308\u129b\u121d\u1362',
    'Inbox':'\u12a5\u1295\u12f0\u1290\u1263','No messages yet.':'\u1218\u120d\u12d5\u12ad\u1276\u127d \u12e8\u1209\u121d\u1362',
    'Type a message...':'\u1218\u120d\u12d5\u12ad\u1275 \u12ed\u12bb\u1349\u1362\u1362\u1362',
    'My Listings':'\u12dd\u122d\u12dd\u122d\u12c8\u127d\u127e','No listings found.':'\u12dd\u122d\u12dd\u122d\u12c8\u127d \u12a0\u120d\u1270\u1308\u129b\u121d\u1362',
    'Payout History':'\u12e8\u12ad\u1348\u12eb \u1235\u122d\u12d3\u1275','No payouts yet.':'\u12ad\u1348\u12eb\u12c8\u127d \u12e8\u1209\u121d\u1362',
    'View Requests':'\u1325\u12eb\u1244\u12c8\u127d\u1295 \u12ed\u1218\u120d\u12a8\u1271',
    // Payment info keys
    'Payment Info':'\u12e8\u12ad\u1348\u12eb \u1218\u1228\u1303',
    'Bank Transfer':'\u12e8\u1263\u1295\u12ad \u12dd\u12cd\u12cd\u122d',
    'No new updates':'\u12a0\u12f2\u1235 \u12dd\u121b\u1290 \u12e8\u1209\u121d',
    'No new notifications':'\u12a0\u12f2\u1235 \u121b\u1233\u12c8\u1242\u12eb \u12e8\u1209\u121d',
    'Save Settings':'\u1245\u1295\u1265\u122e\u127d\u1295 \u12a0\u1235\u1240\u121d\u1325',
    'My Active Requests':'\u1295\u1241 \u1325\u12eb\u1244\u12c8\u127d\u127e',
    // Home page keys
    "Ethiopia's #1 Land Marketplace":'የኢትዮጵያ ቁጥር 1 የመሬት ገበያ',
    'Find Your Perfect Plot of Land':'ተስማሚ መሬት ይፈልጉ',
    'The most trusted platform for buying and selling land in Ethiopia.':'በኢትዮጵያ መሬት ለመግዛት እና ለመሸጥ የሚታመን መድረክ።',
    'Enter location, city, or region...':'አካባቢ፣ ከተማ ወይም ክልል ይጻፉ...',
    'Verified Listings':'የተረጋገጡ ዝርዝሮች',
    'Secure Escrow':'ደህና ኤስክሮ',
    'Legal Documents':'ህጋዊ ሰነዶች',
    'Admin Support':'የአድሚን ድጋፍ',
    'Active Listings':'ንቁ ዝርዝሮች',
    'Sold Properties':'የተሸጡ ንብረቶች',
    'Registered Users':'የተመዘገቡ ተጠቃሚዎች',
    'Secure Transactions':'ደህና ግብይቶች',
    'How It Works':'እንዴት ይሰራል',
    'Simple steps to buy or sell land safely':'መሬት ለመግዛት ወይም ለመሸጥ ቀላል ደረጃዎች',
    'Register':'ይመዝገቡ',
    'Create a free account as a buyer or seller.':'እንደ ገዢ ወይም ሻጭ ነፃ መለያ ይፍጠሩ።',
    'Browse Listings':'ዝርዝሮችን ያስሱ',
    'Search and filter verified land listings.':'የተረጋገጡ የመሬት ዝርዝሮችን ይፈልጉ።',
    'Send Request':'ጥያቄ ይላኩ',
    'Submit a purchase request through admin.':'በአድሚን በኩል የግዢ ጥያቄ ያቅርቡ።',
    'Funds held safely until ownership is verified.':'ባለቤትነት እስኪረጋገጥ ድረስ ብሩ ደህና ይያዛል።',
    'Complete Sale':'ሽያጩን ያጠናቅቁ',
    'Ownership transferred, funds released to seller.':'ባለቤትነት ተዛወረ፣ ብሩ ለሻጩ ተለቀቀ።',
    'Browse by Type':'በዓይነት ያስሱ',
    'Find the right land for your needs':'ለፍላጎትዎ ትክክለኛ መሬት ያግኙ',
    'Featured Listings':'ተለይተው የቀረቡ ዝርዝሮች',
    'Latest verified properties available for sale':'ለሽያጭ ዝግጁ የሆኑ የተረጋገጡ ንብረቶች',
    'View Details':'ዝርዝር ይመልከቱ',
    'View All Listings':'ሁሉንም ዝርዝሮች ይመልከቱ',
    'Ready to Buy or Sell Land?':'መሬት ለመግዛት ወይም ለመሸጥ ዝግጁ ነዎት?',
    'Join thousands of Ethiopians using Ashashach for safe land transactions.':'ደህና የመሬት ግብይት ለማድረግ አሻሻጭን ይጠቀሙ።',
    'Get Started Free':'ነፃ ይጀምሩ',
    'Contact Us':'ያግኙን',
    'Home':'ቤት',
    'Search Land':'መሬት ይፈልጉ',
    'About Us':'ስለ እኛ',
    'Contact':'ያግኙን',
    'Login':'ግባ',
    'Register':'ይመዝገቡ',
    // About page
    'About Ashashach':'ስለ አሻሻጭ',
    'Connecting Buyers and Sellers in the Modern Ethiopian Land Market.':'ዘመናዊ የኢትዮጵያ የመሬት ገበያ ውስጥ ገዢዎችን እና ሻጮችን ያገናኛል።',
    'Our Mission':'ተልዕኮአችን',
    'Ashashach is a web-based land brokerage system designed to make land transactions transparent, secure, and fast.':'አሻሻጭ የመሬት ግብይቶችን ግልፅ፣ ደህና እና ፈጣን ለማድረግ የተነደፈ ስርዓት ነው።',
    'Get Started':'ይጀምሩ',
    'Our Values':'እሴቶቻችን',
    'Security':'ደህንነት',
    'Every transaction is protected by our escrow system.':'እያንዳንዱ ግብይት በኤስክሮ ስርዓታችን ይጠበቃል።',
    'Transparency':'ግልፅነት',
    'All listings are verified before going live.':'ሁሉም ዝርዝሮች ከመለቀቃቸው በፊት ይረጋገጣሉ።',
    'Speed':'ፍጥነት',
    'Fast approvals and quick communication.':'ፈጣን ማጽደቅ እና ፈጣን ግንኙነት።',
    'Trust':'እምነት',
    'We connect buyers and sellers with integrity.':'ገዢዎችን እና ሻጮችን በታማኝነት እናገናኛለን።',
    'Our Team':'ቡድናችን',
    'The people behind Ashashach':'የአሻሻጭ ቡድን',
    'Lead Developer':'ዋና ገንቢ',
    'UI/UX Designer':'UI/UX ዲዛይነር',
    'Backend Developer':'ባክኤንድ ገንቢ',
    'Project Manager':'የፕሮጀክት ሥራ አስኪያጅ',
    'Ready to Get Started?':'ለመጀመር ዝግጁ ነዎት?',
    'Join Ashashach today and experience safe land transactions.':'ዛሬ አሻሻጭን ይቀላቀሉ እና ደህና የመሬት ግብይት ያጣጥሙ።',
    'Register Now':'አሁን ይመዝገቡ',
    // Contact page
    'Get In Touch':'ያግኙን',
    'Phone':'ስልክ',
    'Email Address':'ኢሜይል አድራሻ',
    'Working Hours':'የስራ ሰዓት',
    '24/7 Always Available':'24/7 ሁልጊዜ ዝግጁ',
    'Your message goes directly to our admin team.':'መልዕክትዎ ቀጥታ ወደ አድሚን ቡድናችን ይሄዳል።',
    'Send us a Message':'መልዕክት ይላኩልን',
    'Full Name':'ሙሉ ስም',
    'Subject':'ርዕሰ ጉዳይ',
    'Message':'መልዕክት',
    'Send Message':'መልዕክት ላክ',
    // view_land page
    'Back to Listings':'ወደ ዝርዝሮች ተመለስ',
    'Description':'መግለጫ',
    'Area':'ስፋት',
    'Verified & Available':'ተረጋግጧል እና ዝግጁ ነው',
    'Listed':'የተዘረዘረበት',
    'Secure Escrow':'ደህና ኤስክሮ',
    'All payments are held securely by admin until ownership is verified.':'ሁሉም ክፍያዎች ባለቤትነት እስኪረጋገጥ ድረስ በአድሚን ይያዛሉ።',
    'Send Purchase Request':'የግዢ ጥያቄ ላክ',
    'Request Already Sent':'ጥያቄ ተልኳል',
    'Ask Admin':'አድሚን ጠይቅ',
    'Login to Send Request':'ጥያቄ ለመላክ ግባ',
    'Safety Tip':'የደህንነት ምክር',
    'Always verify land documents (Carta) at the local sub-city land administration office before making any payments.':'ማንኛውም ክፍያ ከማድረግዎ በፊት የካርታ ሰነዶችን በአካባቢ ቢሮ ያረጋግጡ።',
  }
};

function toggleLang() {
  const current = localStorage.getItem('ashLang') || 'en';
  const next = current === 'en' ? 'am' : 'en';
  localStorage.setItem('ashLang', next);
  const btn = document.getElementById('langBtn');
  if (btn) btn.textContent = next === 'am' ? 'EN' : 'አማ';
  applyLang();
}

function t(key) {
  const lang = localStorage.getItem('ashLang') || 'en';
  return TRANSLATIONS[lang]?.[key] || key;
}

function applyLang() {
  const lang = localStorage.getItem('ashLang') || 'en';
  document.querySelectorAll('[data-t]').forEach(el => {
    const key = el.getAttribute('data-t');
    const val = TRANSLATIONS[lang]?.[key];
    if (val) el.textContent = val;
  });
  document.querySelectorAll('[data-t-placeholder]').forEach(el => {
    const key = el.getAttribute('data-t-placeholder');
    const val = TRANSLATIONS[lang]?.[key];
    if (val) el.placeholder = val;
  });
  // Update lang toggle button text
  const langBtn = document.getElementById('langBtn');
  if (langBtn) langBtn.textContent = lang === 'am' ? 'EN' : 'አማ';
  document.documentElement.lang = lang === 'am' ? 'am' : 'en';
  if (lang === 'am') {
    document.body.style.fontFamily = "'Noto Sans Ethiopic', 'Nyala', 'Ebrima', 'Segoe UI', sans-serif";
  } else {
    document.body.style.fontFamily = '';
  }
}

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('.lang-toggle button').forEach(btn => {
    btn.addEventListener('click', () => {
      localStorage.setItem('ashLang', btn.dataset.lang);
      applyLang();
    });
  });
  applyLang();

  const topHamburger = document.getElementById('topHamburger');
  const topnavLinks  = document.querySelector('.dash-topnav .topnav-links');
  if (topHamburger && topnavLinks) {
    topHamburger.addEventListener('click', e => { e.stopPropagation(); topnavLinks.classList.toggle('open'); });
    document.addEventListener('click', () => topnavLinks.classList.remove('open'));
  }

  const hamburger  = document.getElementById('hamburger');
  const navLinks   = document.getElementById('navLinks');
  const navActions = document.getElementById('navActions');
  if (hamburger) {
    hamburger.addEventListener('click', () => {
      navLinks?.classList.toggle('open');
      navActions?.classList.toggle('open');
    });
  }

  const sidebarToggle = document.getElementById('sidebarToggle');
  const sidebar       = document.querySelector('.sidebar');
  if (sidebarToggle && sidebar) {
    sidebarToggle.addEventListener('click', () => sidebar.classList.toggle('open'));
    document.addEventListener('click', e => {
      if (!sidebar.contains(e.target) && !sidebarToggle.contains(e.target))
        sidebar.classList.remove('open');
    });
  }

  document.querySelectorAll('.close-btn').forEach(btn => {
    btn.addEventListener('click', () => btn.closest('.alert')?.remove());
  });
  document.querySelectorAll('.alert[data-auto-dismiss]').forEach(el => {
    setTimeout(() => el.remove(), 4000);
  });

  document.querySelectorAll('.pass-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
      const input = btn.previousElementSibling;
      if (!input) return;
      const isPass = input.type === 'password';
      input.type = isPass ? 'text' : 'password';
      btn.textContent = isPass ? '🙈' : '👁';
    });
  });

  const regForm   = document.getElementById('regForm');
  const passInput = document.getElementById('regPass');
  const confInput = document.getElementById('confPass');
  const passError = document.getElementById('passError');
  if (regForm && passInput && confInput) {
    regForm.addEventListener('submit', e => {
      if (passInput.value !== confInput.value) {
        e.preventDefault();
        passError?.classList.add('show');
        confInput.focus();
      } else {
        passError?.classList.remove('show');
      }
    });
    confInput.addEventListener('input', () => {
      if (passInput.value === confInput.value) passError?.classList.remove('show');
    });
  }

  document.querySelectorAll('[data-confirm]').forEach(el => {
    el.addEventListener('click', e => {
      if (!confirm(el.dataset.confirm)) e.preventDefault();
    });
  });
});
