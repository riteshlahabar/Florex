# Staff guide: the FLOREX admin panel

For the people who run the shop every day. Open `/admin` on the shop's address and sign in with your email and
password. You see only the menu items your role may use.

## Every morning

1. **Dashboard.** The **New orders** card lists paid orders nobody has started. The other figures (customers to approve,
   low stock, refunds, today's deliveries) each open their own list.
2. **Delivery > Deliveries.** Choose today, tick the orders of one area and give them to a delivery person.
3. **Catalogue > Stock.** Look at Low and Out.

## Orders

- An order is paid before you see it as new. Unpaid orders end by themselves and give the stock back.
- Move an order with the three-dots menu on **Orders > All orders**, or on its own page:
  Confirmed, Processing, Quality check, Packed, Delivery assigned, Dispatched, Delivered, Completed.
  Quality check and Delivery assigned may be skipped.
- The customer gets a message when the order is confirmed, being prepared, on its way and delivered.
- **Packing slip** prints the address and items without prices. Put it with the parcel.
- **Internal notes** are only for staff. The customer never sees them.
- **Cancel** asks for a reason, and the customer reads it. The money goes back automatically.
- A customer may ask to cancel an order already being prepared. Approve or decline it from the same menu.

## Delivery

- **Delivered** needs the name of the person who took the flowers and the time.
- **Delivery failed** needs a reason. Then either try again the same day, or reschedule to a new date and slot.
- **Delivery > Calendar** and **Closed days**: close a whole day, or one slot on one date. **Slots** sets how many orders a
  slot takes. **PIN codes** says where you deliver and what it costs.
- Somebody on holiday: **Delivery > Delivery staff**, switch them to not available.

## Customers

- A new customer sees no prices and cannot buy until you approve them: **Customers > Customers**, open the person, then
  approve, reject or ask for more information. They get a message each time.
- Suspend signs the customer out everywhere, hides prices again and stops buying. Reactivate undoes it.
- **Customers > Messages** are the contact form. **Catalogue > Questions** are about a product: write the answer and
  publish it.
- **Catalogue > Reviews**: publish or turn down. **Reported content**: take it down or keep it.

## Products and stock

- **Catalogue > Products > Add.** Every option (size, pack) has its own price, stock, smallest quantity and step.
- To make a similar product, use Duplicate. To stop selling one, switch it off or archive it. A product that was ordered
  cannot be deleted.
- Change stock on **Catalogue > Stock**: received, damaged, written off, or a wrong count. Always give the reason; the
  history keeps who did it. Orders change the stock by themselves.
- Lists can be exported and, where there is an Import button, changed in Excel and imported again.

## Coupons and campaigns

- **Promotions > Coupons**: percent or amount, dates, smallest order, number of uses, and for which products, categories
  or customers. Keep it as a draft until it is ready.
- **Promotions > Campaigns** go only to customers who said yes to offers. Read it twice: a sent message cannot be called back.

## Payments and refunds

- **Orders > Payments** shows every payment. A cancelled order is refunded by itself.
- Use **Refund** only for money that came in after an order had ended, or for a refund that failed.

## Reports

Sales, orders, customers, products, inventory, payments, coupons and delivery. Choose the dates, then export if you
need the figures elsewhere. Test payments are shown apart from sales.

## Who may do what

| Role | May do |
|---|---|
| Super admin | Everything, also settings, admin users and the change log |
| Manager | Everything except settings, admin users and the change log |
| Operations | Orders, stock and delivery |
| Catalogue manager | Products, categories, prices and stock |
| Content editor | Homepage, menus and pages |
| Customer support | Sees orders and customers; answers messages and questions |
| Finance manager | Sees orders and sales; payments and refunds |
| Delivery manager | Moves orders on; everything under Delivery |

## Rules that keep the shop safe

- Everybody has their own account. Never share a password. When somebody leaves, a super admin switches them off in
  **System > Admin users**.
- Only a super admin changes **Content > Settings**. **System > Change log** shows who changed a price, stock, setting or role.
- If a button gives an error or a customer did not get a message, note the order number and the time, and tell the super admin.
