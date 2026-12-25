---
paths:
  - "src/Service/VirtualDate.php"
  - "src/Service/HolidayConnector.php"
  - "src/Controller/DayController.php"
  - "src/Controller/UpcomingController.php"
  - "src/EventSubscriber/SitemapSubscriber.php"
  - "templates/day/**"
  - "templates/upcoming/**"
  - "tests/Service/VirtualDateTest.php"
  - "tests/Service/HolidayConnectorTest.php"
---

## Virtual Date System

The app treats every year as having 367 days (Feb has 30 days: Feb 28->29->30->Mar 1). `VirtualDate` is a static utility that handles this virtual calendar, including navigation
between days, date validation, and mapping virtual dates (Feb 29/30) back to real calendar positions. This is central to how day navigation and the upcoming-week view work.
