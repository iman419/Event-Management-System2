// Public holidays. The backend calls the external API Nager.Date.
const HolidayService = {
    getByYear(year) {
        return Api.request(`/holidays/${Number(year)}`);
    }
};
